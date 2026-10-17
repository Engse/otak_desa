<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * FIX AUDIT FASE 1: middleware ini sudah ada sejak awal tapi TIDAK PERNAH
 * dipasang ke grup route /staff maupun /internal di kedua project asal
 * (routes/web.php Project B bahkan berkomentar eksplisit "Tanpa proteksi
 * auth sementara"). Sekarang benar-benar didaftarkan di routes/web.php,
 * dan diperbaiki agar memakai guard Auth bawaan Laravel (lihat juga fix
 * di StaffAuthController - login sebelumnya cuma set session manual tanpa
 * Auth::login(), sehingga auth()->user() di sidebar/topbar akan selalu
 * null dan menyebabkan error setelah login).
 */
class StaffAuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check() || ! Auth::user()->isStaff()) {
            // Permintaan fetch/AJAX (mis. pencarian global) menerima 401 JSON, bukan HTML hasil pengalihan.
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Silakan masuk terlebih dahulu.'], 401);
            }

            return redirect()->route('public.home')->with('error', 'Silakan masuk terlebih dahulu. Area ini khusus perangkat desa.');
        }

        return $next($request);
    }
}
