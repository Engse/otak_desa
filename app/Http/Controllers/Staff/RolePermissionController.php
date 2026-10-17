<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\StaffRole;

/**
 * Matriks jabatan x izin (HANYA-BACA), dibaca dari database. Izin: roles.manage.
 * Perubahan izin dilakukan lewat PermissionSeeder (lihat docs/RBAC.md); belum ada editor di UI.
 */
class RolePermissionController extends Controller
{
    public function index()
    {
        $permissions = Permission::orderBy('module')->orderBy('id')->get(['id', 'name', 'slug', 'module']);

        return view('staff.pengguna.peran', [
            'roles' => StaffRole::with('permissions:id')->withCount('users')->orderBy('id')->get(),
            'permissions' => $permissions,
            'modules' => $permissions->groupBy('module'),
        ]);
    }
}
