<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

/**
 * Lupa/atur ulang kata sandi — KHUSUS akun warga. Kriteria 'role' => 'warga' ikut dalam
 * pencarian akun, jadi akun staff/Kades tidak dapat direset lewat jalur publik ini
 * (kata sandi staff diatur oleh admin sistem).
 * Respons selalu sama, apa pun status emailnya (tidak membocorkan siapa yang terdaftar).
 */
class PasswordResetController extends Controller
{
    public function showForgot()
    {
        return view('warga.auth.forgot');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:190']], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $email = Str::lower(trim((string) $request->input('email')));

        try {
            Password::broker()->sendResetLink(['email' => $email, 'role' => User::ROLE_WARGA]);
        } catch (\Throwable $e) {
            report($e);
        }

        AuditLogger::log('password_reset_requested', 'auth', null, "Permintaan atur ulang kata sandi warga: {$email}");

        return back()->with('success', 'Jika email tersebut terdaftar sebagai akun warga, tautan untuk mengatur ulang kata sandi sudah dikirim. Periksa kotak masuk atau folder spam.');
    }

    public function showReset(Request $request, string $token)
    {
        return view('warga.auth.reset', ['token' => $token, 'email' => (string) $request->query('email', '')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ], [
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.letters' => 'Kata sandi harus mengandung huruf.',
            'password.numbers' => 'Kata sandi harus mengandung angka.',
        ]);

        $status = Password::broker()->reset(
            [
                'email' => Str::lower(trim($validated['email'])),
                'password' => $validated['password'],
                'password_confirmation' => (string) $request->input('password_confirmation'),
                'token' => $validated['token'],
                'role' => User::ROLE_WARGA,
            ],
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password, // cast 'hashed'
                    'remember_token' => Str::random(60),
                ])->save();

                AuditLogger::log('password_reset', 'auth', $user, 'Kata sandi warga diatur ulang', [], $user);
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('warga.login')->with('success', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.');
        }

        return back()->withInput($request->only('email'))
            ->with('error', 'Tautan tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.');
    }
}
