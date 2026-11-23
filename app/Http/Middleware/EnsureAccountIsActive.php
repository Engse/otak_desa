<?php

namespace App\Http\Middleware;

use App\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun yang dinonaktifkan (users.is_active = false) langsung dikeluarkan dari sesi aktifnya,
 * di seluruh route web (warga maupun staff). Nilai null/tidak ada dianggap aktif.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && $user->is_active === false) {
            AuditLogger::log('login_blocked', 'auth', $user, 'Sesi akun nonaktif diakhiri', [], $user);

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akun dinonaktifkan.'], 401);
            }

            return redirect()->route('public.home')->with('error', 'Akun Anda dinonaktifkan. Silakan hubungi Kantor Desa.');
        }

        return $next($request);
    }
}
