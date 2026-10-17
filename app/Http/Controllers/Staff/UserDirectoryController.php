<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\StaffRole;
use App\Models\User;
use App\Support\Like;
use Illuminate\Http\Request;

/**
 * Daftar pengguna staf (HANYA-BACA). Izin: users.manage. Tidak pernah menampilkan password/PIN.
 * Membuat/mengubah/menonaktifkan akun BELUM tersedia di UI (lihat docs/STATUS.md).
 */
class UserDirectoryController extends Controller
{
    public function index(Request $request)
    {
        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $role = is_string($request->query('role')) && ctype_digit($request->query('role')) ? (int) $request->query('role') : null;

        $users = User::query()->with('staffRole:id,name,slug')
            ->whereIn('role', ['staff', 'kades'])
            ->when($q !== '', function ($query) use ($q) {
                $like = Like::contains($q);
                $esc = Like::ESCAPE;
                $query->where(fn ($w) => $w->whereRaw("LOWER(name) LIKE ? {$esc}", [$like])->orWhereRaw("LOWER(email) LIKE ? {$esc}", [$like]));
            })
            ->when($role, fn ($query) => $query->where('staff_role_id', $role))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('staff.pengguna.index', [
            'users' => $users,
            'roles' => StaffRole::orderBy('name')->get(['id', 'name']),
            'q' => $q,
            'roleId' => $role,
            // Aktivitas terakhir dari audit log (bukan kolom palsu): hanya untuk pengguna pada halaman ini.
            'lastActivity' => AuditLog::query()->whereIn('user_id', $users->pluck('id'))
                ->selectRaw('user_id, max(created_at) as last_at')->groupBy('user_id')->pluck('last_at', 'user_id'),
        ]);
    }
}
