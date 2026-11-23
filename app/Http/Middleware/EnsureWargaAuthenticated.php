<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gerbang "Akun Saya" (/akun). Hanya role warga.
 *  - Belum login : ke halaman masuk warga (URL tujuan diingat).
 *  - Staff/Kades : diarahkan ke dashboard mereka (akun staff tidak punya "Akun Saya" warga).
 */
class EnsureWargaAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Silakan masuk terlebih dahulu.'], 401);
            }

            return redirect()->guest(route('warga.login'))->with('info', 'Silakan masuk atau daftar akun warga terlebih dahulu.');
        }

        if (! $user->isWarga()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Halaman ini khusus akun warga.'], 403);
            }

            return redirect()->route($user->isKades() ? 'kades.dashboard' : 'staff.dashboard')
                ->with('info', 'Halaman "Akun Saya" khusus akun warga. Anda masuk sebagai perangkat desa.');
        }

        return $next($request);
    }
}
