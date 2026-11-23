<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Verifikasi email akun warga lewat tautan bertanda tangan (signed URL, 60 menit). */
class VerificationController extends Controller
{
    public function verify(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = User::query()->warga()->whereKey($id)->first();

        abort_unless($user && hash_equals(sha1($user->getEmailForVerification()), $hash), 403, 'Tautan verifikasi tidak valid.');

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            AuditLogger::log('email_verified', 'auth', $user, 'Email warga terverifikasi', [], $user);
        }

        return redirect()->route(Auth::check() ? 'warga.dashboard' : 'warga.login')
            ->with('success', 'Email berhasil diverifikasi. Balasan dari desa kini dikirim ke email Anda.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return back()->with('info', 'Email Anda sudah terverifikasi.');
        }

        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Email verifikasi gagal dikirim. Coba lagi beberapa saat lagi atau hubungi Kantor Desa.');
        }

        return back()->with('success', 'Email verifikasi dikirim ulang. Periksa kotak masuk Anda.');
    }
}
