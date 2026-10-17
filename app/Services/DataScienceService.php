<?php

namespace App\Services;

use App\Models\BudgetRealization;
use App\Models\Complaint;
use App\Models\DevelopmentProgress;
use App\Models\Document;
use App\Models\DocumentAlert;
use App\Models\DocumentCategory;
use App\Models\LetterRequest;
use App\Support\Series;

/**
 * DESA DATA SCIENCE (Member 3): EDA ringan, KPI, tren, deteksi anomali
 * (z-score), dan prakiraan linear sederhana untuk halaman /staff/data-science.
 * Semua perhitungan agnostik database (agregasi di PHP) dan hanya memakai
 * data agregat - tidak ada data pribadi yang ikut ke grafik/AI.
 */
class DataScienceService
{
    public function __construct(
        private StatisticsService $stats,
        private InsightService $insights,
    ) {
    }

    /** @return array<string, mixed> */
    public function dashboard(): array
    {
        $months = Series::months(8);
        $labels = Series::labels($months);

        $letters = LetterRequest::with('letterType:id,processing_days')->get(['id', 'letter_type_id', 'status', 'submitted_at', 'completed_at']);
        $complaints = Complaint::get(['id', 'category', 'status', 'submitted_at', 'resolved_at']);

        $letterSeries = Series::countByMonth($letters->pluck('submitted_at'), $months);
        $complaintSeries = Series::countByMonth($complaints->pluck('submitted_at'), $months);

        $forecastLabels = [];
        for ($i = 1; $i <= 3; $i++) {
            $forecastLabels[] = now()->startOfMonth()->addMonths($i)->translatedFormat('M Y');
        }

        $anomalies = [];
        foreach (Series::anomalies($letterSeries) as $a) {
            $anomalies[] = ['area' => 'Pelayanan', 'title' => $labels[$a['index']], 'detail' => 'Jumlah permohonan '.(int) $a['value'].' (z='.$a['z'].') menyimpang dari pola 8 bulan.', 'severity' => $a['z'] > 0 ? 'warning' : 'info'];
        }
        foreach (Series::anomalies($complaintSeries) as $a) {
            $anomalies[] = ['area' => 'Pengaduan', 'title' => $labels[$a['index']], 'detail' => 'Jumlah pengaduan '.(int) $a['value'].' (z='.$a['z'].') menyimpang dari pola 8 bulan.', 'severity' => $a['z'] > 0 ? 'warning' : 'info'];
        }

        $programs = $this->insights->programRows();
        foreach ($programs->where('late_risk', true) as $p) {
            $anomalies[] = ['area' => 'Pembangunan', 'title' => $p['name'], 'detail' => "Progres {$p['progress']}% tertinggal dari jadwal ({$p['elapsed_pct']}% waktu berjalan).", 'severity' => 'warning'];
        }
        foreach ($programs->where('budget_mismatch', true) as $p) {
            $anomalies[] = ['area' => 'Anggaran', 'title' => $p['name'], 'detail' => "Realisasi anggaran {$p['realized_pct']}% jauh di atas progres fisik {$p['progress']}%.", 'severity' => 'critical'];
        }

        $done = $letters->filter(fn ($l) => $l->completed_at && $l->submitted_at);
        $avgDays = $done->isNotEmpty() ? round($done->avg(fn ($l) => $l->submitted_at->diffInHours($l->completed_at) / 24), 1) : 0.0;
        $active = $programs->whereIn('status', ['ongoing', 'delayed']);
        $budget = $this->stats->budgetSummary();

        return [
            'labels' => $labels,
            'letters' => $letterSeries,
            'complaints' => $complaintSeries,
            'forecast' => [
                'labels' => $forecastLabels,
                'letters' => Series::forecast($letterSeries, 3),
                'complaints' => Series::forecast($complaintSeries, 3),
                'method' => 'Regresi linear sederhana (least squares) atas 8 bulan terakhir — indikatif, bukan jaminan.',
            ],
            'anomalies' => $anomalies,
            'development' => $this->developmentTrend($months, $labels),
            'budget' => $this->budgetMonthly($budget),
            'programs' => $programs->all(),
            'completeness' => $this->completeness(),
            'complaint_categories' => $complaints->groupBy('category')->map->count()->sortDesc()->all(),
            'kpis' => [
                'population' => $this->stats->overview()['population'],
                'letters_total' => $letters->count(),
                'letters_completion_rate' => $letters->count() ? round($letters->where('status', 'completed')->count() / $letters->count() * 100, 1) : 0.0,
                'avg_processing_days' => $avgDays,
                'sla_breaches' => $this->insights->slaBreaches(),
                'complaints_total' => $complaints->count(),
                'complaints_resolution_rate' => $complaints->count() ? round($complaints->whereIn('status', ['resolved', 'closed'])->count() / $complaints->count() * 100, 1) : 0.0,
                'avg_program_progress' => $active->isNotEmpty() ? round($active->avg('progress'), 1) : 0.0,
                'budget_percent' => $budget['percent'],
            ],
            'population' => $this->stats->overview(),
        ];
    }

    /** @return array{labels:array<int,string>,avg:array<int,?float>} */
    private function developmentTrend(array $months, array $labels): array
    {
        $reports = DevelopmentProgress::get(['percentage', 'reported_at']);
        $avg = [];
        $carry = null;

        foreach ($months as $month) {
            $inMonth = $reports->filter(fn ($r) => $r->reported_at && $r->reported_at->format('Y-m') === $month->format('Y-m'));
            $carry = $inMonth->isNotEmpty() ? round($inMonth->avg('percentage'), 1) : $carry;
            $avg[] = $carry;
        }

        return ['labels' => $labels, 'avg' => $avg];
    }

    /** @return array<string, mixed> */
    private function budgetMonthly(array $summary): array
    {
        $rows = BudgetRealization::where('type', 'expense')->where('period_year', $summary['year'])
            ->get(['period_month', 'realized_amount']);

        $monthly = array_fill(1, 12, 0.0);
        foreach ($rows as $row) {
            if ($row->period_month) {
                $monthly[(int) $row->period_month] += (float) $row->realized_amount;
            }
        }

        $labels = [];
        for ($m = 1; $m <= 12; $m++) {
            $labels[] = now()->startOfYear()->addMonths($m - 1)->translatedFormat('M');
        }

        return [
            'labels' => $labels,
            'monthly_million' => array_map(fn ($v) => round($v / 1_000_000, 1), array_values($monthly)),
            'summary' => $summary,
        ];
    }

    /** @return array<string, mixed> */
    private function completeness(): array
    {
        $year = (int) now()->year;
        $categories = DocumentCategory::orderBy('order_number')->get();
        $counts = Document::where('status', 'published')->where('year', $year)->get(['category_id'])->groupBy('category_id')->map->count();

        $rows = $categories->map(fn ($c) => ['name' => $c->name, 'count' => (int) ($counts[$c->id] ?? 0)])->all();
        $filled = collect($rows)->where('count', '>', 0)->count();

        return [
            'year' => $year,
            'rows' => $rows,
            'score' => count($rows) ? round($filled / count($rows) * 100) : 0,
            'active_alerts' => DocumentAlert::active()->count(),
        ];
    }
}
