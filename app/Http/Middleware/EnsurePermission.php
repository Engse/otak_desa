<?php

namespace App\Http\Middleware;

use App\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * RBAC: 'permission:news.publish' atau 'permission:reports.view,monitoring.manage'
 * (lolos bila user punya SALAH SATU izin). Kepala Desa memegang semua izin.
 */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = Auth::user();

        if (! $user || ! $user->isStaff() || ! $user->hasAnyPermission($permissions)) {
            if ($user) {
                AuditLogger::log('denied', 'security', null, 'Akses ditolak: '.$request->method().' /'.$request->path(), [
                    'required' => $permissions,
                ]);
            }

            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        return $next($request);
    }
}
