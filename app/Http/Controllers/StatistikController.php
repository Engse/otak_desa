<?php

namespace App\Http\Controllers;

use App\Services\StatisticsService;

/** Statistik publik (agregat). Tidak pernah menampilkan data pribadi. */
class StatistikController extends Controller
{
    public function show(StatisticsService $stats, string $kind = 'penduduk')
    {
        abort_unless(array_key_exists($kind, StatisticsService::KINDS), 404);

        return view('warga.statistik.show', [
            'kind' => $kind,
            'kinds' => StatisticsService::KINDS,
            'data' => $stats->forKind($kind),
        ]);
    }
}
