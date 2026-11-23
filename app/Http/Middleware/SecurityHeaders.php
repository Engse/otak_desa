<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Header keamanan dasar untuk seluruh respons web. */
class SecurityHeaders
{
    /** Halaman yang tidak boleh disimpan cache browser/proxy (data pribadi, sesi login). */
    private const NO_STORE_PATHS = [
        'staff', 'staff/*', 'kades', 'kades/*',
        'akun', 'akun/*', 'masuk', 'daftar', 'lupa-password', 'reset-password/*', 'verifikasi-email/*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Tombol "Back" setelah logout tidak boleh menampilkan halaman staff/akun dari cache.
        if ($request->is(...self::NO_STORE_PATHS)) {
            $response->headers->set('Cache-Control', 'no-store, private, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }
}
