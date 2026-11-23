<?php

namespace App\Http\Middleware;

use App\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gerbang area /staff dan /kades. Hanya akun ber-role staff/kades yang lolos.
 *
 *  - Belum login            : dialihkan ke beranda (JSON: 401).
 *  - Login sebagai warga    : DITOLAK + dicatat di audit log (JSON: 403). Warga tidak pernah
 *                             boleh menyentuh data internal desa.
 *  - Tidak aktif berlebihan : sesi staff diakhiri otomatis setelah config('portal.staff_idle_timeout')
 *                             menit tanpa aktivitas (0 = nonaktif).
 *
 * Perubahan role/is_active di database berlaku seketika: user dimuat ulang dari DB di setiap request.
 */
class StaffAuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user) {
            // Permintaan fetch/AJAX (mis. pencarian global) menerima 401 JSON, bukan HTML hasil pengalihan.
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Silakan masuk terlebih dahulu.'], 401);
            }

            return redirect()->route('public.home')->with('error', 'Silakan masuk terlebih dahulu. Area ini khusus perangkat desa.');
        }

        if (! $user->isStaff()) {
            AuditLogger::log('denied', 'security', null, 'Akun non-staff mencoba area staff: '.$request->method().' /'.$request->path());

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Area ini khusus perangkat desa.'], 403);
            }

            return redirect()->route('warga.dashboard')->with('error', 'Area ini khusus perangkat desa. Akun warga tidak memiliki akses.');
        }

        $limit = (int) config('portal.staff_idle_timeout', 30);
        $last = $request->session()->get('staff_last_activity');

        if ($limit > 0 && $last && (now()->timestamp - (int) $last) > $limit * 60) {
            AuditLogger::log('logout', 'auth', $user, 'Sesi berakhir otomatis (tidak aktif '.$limit.' menit)', [], $user);

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sesi berakhir. Silakan masuk kembali.'], 401);
            }

            return redirect()->route('public.home')->with('error', 'Sesi berakhir karena tidak ada aktivitas. Silakan masuk kembali.');
        }

        $request->session()->put('staff_last_activity', now()->timestamp);

        return $next($request);
    }
}
