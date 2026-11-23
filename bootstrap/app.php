<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\StaffAuthMiddleware;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\EnsureWargaAuthenticated;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\RequireWargaLogin;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'staff.auth' => StaffAuthMiddleware::class,
            // FIX AUDIT FASE 1: belum ada pembeda role Kades vs staff biasa
            // di route manapun pada kedua project asal. Dipakai sebagai
            // 'role:kades' pada grup route /kades di routes/web.php.
            'role' => EnsureUserHasRole::class,
            // RBAC berbasis izin: 'permission:news.publish' (lihat PermissionSeeder).
            'permission' => EnsurePermission::class,
            // Akun warga (role "warga"): area "Akun Saya" dan opsi wajib-login permohonan surat.
            'warga.auth' => EnsureWargaAuthenticated::class,
            'warga.required' => RequireWargaLogin::class,
        ]);

        // Akun nonaktif langsung dikeluarkan di semua route web; lalu header keamanan.
        $middleware->appendToGroup('web', EnsureAccountIsActive::class);
        $middleware->appendToGroup('web', SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Endpoint /api/* selalu membalas JSON (termasuk error validasi 422).
        $exceptions->shouldRenderJsonWhen(fn ($request, \Throwable $e) => $request->is('api/*') || $request->expectsJson());
    })->create();

