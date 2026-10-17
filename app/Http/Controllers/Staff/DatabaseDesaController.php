<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Family;
use App\Models\Resident;
use App\Services\DataQualityService;

/**
 * Database Desa - ringkasan & riwayat perubahan. Seluruh angka dihitung dari database
 * (DataQualityService); semua isi database demo adalah DATA DEMO.
 */
class DatabaseDesaController extends Controller
{
    public function index(DataQualityService $quality)
    {
        $regions = Resident::active()->whereNotNull('dusun')
            ->selectRaw('dusun, count(*) as residents')->groupBy('dusun')->orderBy('dusun')->get()
            ->map(fn ($row) => [
                'dusun' => $row->dusun,
                'residents' => (int) $row->residents,
            ]);

        $familiesByDusun = Family::whereNotNull('dusun')->selectRaw('dusun, count(*) as total')->groupBy('dusun')->pluck('total', 'dusun');
        $rtrwByDusun = Family::select('dusun', 'rw', 'rt')->whereNotNull('dusun')->distinct()->get()->groupBy('dusun')->map->count();

        return view('staff.database.index', [
            'stats' => $quality->summary(),
            'regions' => $regions->map(fn ($r) => $r + [
                'families' => (int) ($familiesByDusun[$r['dusun']] ?? 0),
                'rtrw' => (int) ($rtrwByDusun[$r['dusun']] ?? 0),
            ]),
            'recent' => Resident::active()->latest('updated_at')->limit(8)->get(),
            'activity' => AuditLog::where('module', 'penduduk')->latest('created_at')->limit(8)->get(),
        ]);
    }

    /** Riwayat Perubahan Data: jejak audit modul penduduk (tanpa IP/user-agent). */
    public function history()
    {
        $action = request('action');
        $logs = AuditLog::where('module', 'penduduk')
            ->when(is_string($action) && $action !== '', fn ($q) => $q->where('action', $action))
            ->latest('created_at')->paginate(20)->withQueryString();

        return view('staff.database.riwayat', [
            'logs' => $logs,
            'actions' => AuditLog::where('module', 'penduduk')->distinct()->orderBy('action')->pluck('action'),
        ]);
    }
}
