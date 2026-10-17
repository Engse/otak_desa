<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Login perangkat desa: email + kata sandi (atau PIN 4-6 digit yang tetap
 * didukung dari versi sebelumnya). Dilindungi rate limit per IP+email,
 * regenerasi session, dan audit log (berhasil/gagal/logout).
 */
class StaffAuthController extends Controller
{
    public function index()
    {
        return redirect()->route('public.home');
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:190',
            'password' => 'required|string|max:100',
        ], [
            'email.required' => 'Email wajib diisi.',
            'password.required' => 'Kata sandi atau PIN wajib diisi.',
        ]);

        $email = strtolower($validated['email']);
        $throttleKey = 'staff-login:'.$request->ip().'|'.$email;

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            AuditLogger::log('login_blocked', 'auth', null, "Login diblokir sementara untuk {$email}");

            return back()->with('error', "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.");
        }

        $user = User::whereRaw('LOWER(email) = ?', [$email])
            ->whereIn('role', ['staff', 'kades'])
            ->first();

        $valid = $user && (
            Hash::check($validated['password'], (string) $user->password)
            || ($user->pin && Hash::check($validated['password'], (string) $user->pin))
        );

        if (! $valid) {
            RateLimiter::hit($throttleKey, 60);
            AuditLogger::log('login_failed', 'auth', null, "Gagal login: {$email}");

            return back()->with('error', 'Email atau kata sandi/PIN salah. Hanya perangkat desa & Kepala Desa yang berhak.');
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, remember: false);
        $request->session()->regenerate();

        // Dipertahankan untuk kompatibilitas Blade lama yang membaca session.
        $request->session()->put([
            'is_staff' => true,
            'staff_role' => $user->role,
            'staff_name' => $user->name,
            'user_id' => $user->id,
        ]);

        AuditLogger::log('login', 'auth', $user, 'Login berhasil', [], $user);

        return redirect()
            ->route($user->isKades() ? 'kades.dashboard' : 'staff.dashboard')
            ->with('success', 'Selamat datang, '.$user->name.'.');
    }

    public function logout(Request $request)
    {
        AuditLogger::log('logout', 'auth', Auth::user(), 'Logout');

        Auth::logout();
        $request->session()->forget(['is_staff', 'staff_role', 'staff_name', 'user_id']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('public.home')->with('info', 'Anda telah keluar dari panel perangkat desa.');
    }
}
