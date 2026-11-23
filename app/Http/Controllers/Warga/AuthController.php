<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Daftar (sign up), masuk, dan keluar untuk AKUN WARGA.
 *
 * Aturan keras:
 *  - Role akun baru SELALU 'warga' (di-hardcode; tidak pernah dibaca dari request).
 *  - Hanya field tervalidasi yang dipakai (bukan $request->all()).
 *  - Akun staff/Kades tidak bisa masuk lewat sini (dan sebaliknya) — jalurnya dipisah.
 *  - Data pribadi seminimal mungkin: nama, email, HP (opsional). NIK tidak disimpan di akun.
 */
class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check() && Auth::user()->isWarga()) {
            return redirect()->route('warga.dashboard');
        }

        return view('warga.auth.login');
    }

    public function showRegister()
    {
        if (Auth::check() && Auth::user()->isWarga()) {
            return redirect()->route('warga.dashboard');
        }

        return view('warga.auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        // Jebakan bot: kolom "website" disembunyikan dari manusia. Bila terisi, pura-pura berhasil.
        if (filled($request->input('website'))) {
            return redirect()->route('public.home');
        }

        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone_number' => ['nullable', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'terms' => ['accepted'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama minimal 3 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk atau gunakan "Lupa kata sandi".',
            'phone_number.regex' => 'Nomor HP tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.letters' => 'Kata sandi harus mengandung huruf.',
            'password.numbers' => 'Kata sandi harus mengandung angka.',
            'terms.accepted' => 'Anda perlu menyetujui penggunaan data untuk layanan desa.',
        ]);

        $user = new User;
        $user->forceFill([
            'name' => trim(strip_tags($validated['name'])),
            'email' => $validated['email'],
            'phone_number' => filled($validated['phone_number'] ?? null) ? Phone::normalize($validated['phone_number']) : null,
            'password' => $validated['password'], // cast 'hashed' meng-hash otomatis
            'role' => User::ROLE_WARGA,           // HARD-CODED: tidak pernah dari input
            'is_active' => true,
            'email_verified_at' => config('portal.warga.require_email_verification') ? null : now(),
        ])->save();

        $mailFailed = false;
        if (! $user->hasVerifiedEmail()) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (\Throwable $e) {
                report($e);
                $mailFailed = true;
            }
        }

        AuditLogger::log('register', 'auth', $user, 'Pendaftaran akun warga', [], $user);

        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->saveQuietly();

        $message = 'Akun berhasil dibuat. Selamat datang, '.$user->name.'.';
        if (! $user->hasVerifiedEmail()) {
            $message .= $mailFailed
                ? ' Email verifikasi gagal dikirim; Anda dapat mengirim ulang dari halaman Akun Saya.'
                : ' Kami mengirim email verifikasi — buka email Anda dan klik tautannya agar balasan desa dapat dikirim ke sana.';
        }

        return redirect()->intended(route('warga.dashboard'))->with('success', $message);
    }

    public function login(Request $request): RedirectResponse
    {
        // Validator manual: form ini juga dipakai dari modal di header, jadi error harus selalu
        // kembali ke halaman /masuk (bukan ke halaman asal yang modalnya sudah tertutup).
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:100'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('warga.login')->withErrors($validator)->withInput($request->only('email'));
        }

        $validated = $validator->validated();
        $email = Str::lower(trim($validated['email']));
        $ipKey = 'warga-login:'.$request->ip().'|'.$email;
        $emailKey = 'warga-login-email:'.$email;

        if (RateLimiter::tooManyAttempts($ipKey, 5) || RateLimiter::tooManyAttempts($emailKey, 15)) {
            $seconds = max(RateLimiter::availableIn($ipKey), RateLimiter::availableIn($emailKey));
            AuditLogger::log('login_blocked', 'auth', null, "Login warga diblokir sementara untuk {$email}");

            return redirect()->route('warga.login')->withInput($request->only('email'))
                ->with('error', "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.");
        }

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        $passwordOk = $user && Hash::check($validated['password'], (string) $user->password);

        if (! $passwordOk || $user->is_active === false) {
            RateLimiter::hit($ipKey, 60);
            RateLimiter::hit($emailKey, 900);
            AuditLogger::log($passwordOk ? 'login_blocked' : 'login_failed', 'auth', null, "Gagal login warga: {$email}");

            return redirect()->route('warga.login')->withInput($request->only('email'))
                ->with('error', 'Email atau kata sandi salah.');
        }

        // Kredensial benar tetapi ini akun perangkat desa: jalurnya berbeda (tidak ada sesi dibuat).
        if (! $user->isWarga()) {
            return redirect()->route('warga.login')->withInput($request->only('email'))
                ->with('error', 'Akun ini adalah akun perangkat desa. Silakan masuk lewat tab "Perangkat Desa".');
        }

        RateLimiter::clear($ipKey);
        RateLimiter::clear($emailKey);

        Auth::login($user, remember: $request->boolean('remember'));
        $request->session()->regenerate();

        // Pastikan penanda sesi staff lama tidak terbawa ke sesi warga.
        $request->session()->forget(['is_staff', 'staff_role', 'staff_name', 'user_id', 'staff_last_activity']);

        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->saveQuietly();
        AuditLogger::log('login', 'auth', $user, 'Login warga berhasil', [], $user);

        return redirect()->intended(route('warga.dashboard'))->with('success', 'Selamat datang, '.$user->name.'.');
    }

    public function logout(Request $request): RedirectResponse
    {
        AuditLogger::log('logout', 'auth', Auth::user(), 'Logout warga');

        Auth::logout();
        $request->session()->forget(['is_staff', 'staff_role', 'staff_name', 'user_id', 'staff_last_activity']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('public.home')->with('info', 'Anda telah keluar dari akun warga.');
    }
}
