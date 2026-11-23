<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Opsional: mewajibkan login untuk permohonan surat bila WARGA_REQUIRE_LOGIN_FOR_LETTERS=true.
 * Default false, jadi alur tanpa login tetap berjalan seperti sebelumnya.
 */
class RequireWargaLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('portal.warga.require_login_for_letters') && ! Auth::check()) {
            return redirect()->guest(route('warga.login'))
                ->with('info', 'Untuk mengajukan surat, silakan masuk atau daftar akun warga terlebih dahulu agar balasan desa dikirim ke email Anda.');
        }

        return $next($request);
    }
}
