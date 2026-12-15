<?php

namespace App\Http\Controllers;

use App\Models\ApbdesItem;
use App\Models\Document;
use App\Models\SakipReport;
use App\Models\VillageProgram;
use App\Support\Nav;

/** SAKIP / Monitoring per tahun: program, target, realisasi, anggaran, progres, laporan kinerja. */
class SakipController extends Controller
{
    public function latest()
    {
        $years = Nav::sakipYears();

        return redirect()->route('public.sakip', ['year' => $years[0] ?? 2026]);
    }

    public function show(int $year)
    {
        $allowedYears = array_values(array_unique(array_merge(range(2019, 2027), Nav::sakipYears())));
        sort($allowedYears);

        abort_unless(in_array($year, $allowedYears, true), 404);

        $programs = VillageProgram::with('developmentProgresses')
            ->where('start_date', '<=', $year.'-12-31')
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $year.'-01-01'))
            ->orderBy('name')->get();

        return view('warga.sakip.show', [
            'year' => $year,
            'years' => $allowedYears,
            'reports' => SakipReport::where('year', $year)->with('document')->orderBy('doc_type')->get(),
            'programs' => $programs,
            'apbdes' => ApbdesItem::where('year', $year)->orderBy('component')->orderBy('category')->get()->groupBy('component'),
            'documents' => Document::public()->where('year', $year)->with('category')->latest('published_at')->limit(8)->get(),
        ]);
    }
}
