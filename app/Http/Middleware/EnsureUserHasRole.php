<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware role-check tambahan untuk membedakan Kades dari staff biasa
 * (audit Fase 1 menemukan tidak ada portal/route yang benar-benar khusus
 * Kades di kedua project asal). Dipasang sebagai 'role:kades' di grup
 * route /kades - dipasang SETELAH 'staff.auth' supaya sudah pasti login.
 *
 * Penggunaan: Route::middleware('role:kades') atau 'role:staff,kades'.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = Auth::user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}
