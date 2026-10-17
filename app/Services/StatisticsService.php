<?php

namespace App\Services;

use App\Models\ApbdesItem;
use App\Models\Complaint;
use App\Models\Document;
use App\Models\Family;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\News;
use App\Models\Resident;
use App\Models\VillageProgram;
use App\Support\Series;
use Illuminate\Support\Facades\Cache;

/**
 * Statistik PUBLIK: hanya angka agregat, tidak pernah data pribadi (NIK,
 * nama, alamat). Hasil di-cache singkat agar beranda tetap ringan.
 */
class StatisticsService
{
    public const AGE_BUCKETS = [
        '0-4' => [0, 4], '5-14' => [5, 14], '15-24' => [15, 24], '25-34' => [25, 34],
        '35-44' => [35, 44], '45-54' => [45, 54], '55-64' => [55, 64], '65+' => [65, 200],
    ];

    public const KINDS = [
        'penduduk' => 'Statistik Penduduk',
        'pendidikan' => 'Data Pendidikan',
        'pekerjaan' => 'Data Pekerjaan',
        'umur' => 'Data Kelompok Umur',
        'gender' => 'Data Jenis Kelamin',
        'wilayah' => 'Data Per Wilayah (Dusun)',
        'rt-rw' => 'Data Per RT/RW',
        'grafik' => 'Grafik Penduduk',
        'pelayanan' => 'Statistik Pelayanan',
        'pengaduan' => 'Statistik Pengaduan',
        'pembangunan' => 'Statistik Pembangunan',
    ];

    public function forget(): void
    {
        Cache::forget('stats.overview.v2');
        Cache::forget('stats.budget.v2');
    }

    /** @return array<string, int> */
    public function overview(): array
    {
        return Cache::remember('stats.overview.v2', 300, function () {
            $active = fn () => Resident::active();

            return [
                'population' => $active()->count(),
                'male' => $active()->where('gender', 'L')->count(),
                'female' => $active()->where('gender', 'P')->count(),
                'families' => Family::count(),
                'rw' => $active()->distinct()->count('rw'),
                'rt' => $active()->select('rw', 'rt')->distinct()->get()->count(),
                'dusun' => $active()->whereNotNull('dusun')->distinct()->count('dusun'),
                'letters_total' => LetterRequest::count(),
                'letters_done' => LetterRequest::where('status', 'completed')->count(),
                'letters_open' => LetterRequest::whereNotIn('status', ['completed', 'rejected'])->count(),
                'complaints_total' => Complaint::count(),
                'complaints_done' => Complaint::whereIn('status', ['resolved', 'closed'])->count(),
                'programs' => VillageProgram::count(),
                'programs_ongoing' => VillageProgram::where('status', 'ongoing')->count(),
                'documents' => Document::public()->count(),
                'news' => News::published()->count(),
            ];
        });
    }

    /** @return array{year:int,planned:float,realized:float,percent:float,income_budget:float,income_realized:float,financing_budget:float,financing_realized:float} */
    public function budgetSummary(?int $year = null): array
    {
        $year ??= (int) (ApbdesItem::max('year') ?: now()->year);

        return Cache::remember('stats.budget.v2.'.$year, 300, function () use ($year) {
            $sum = fn (string $component, string $column) => (float) ApbdesItem::where('year', $year)->where('component', $component)->sum($column);
            $planned = $sum('belanja', 'budget');
            $realized = $sum('belanja', 'realized');

            return [
                'year' => $year,
                'planned' => $planned,
                'realized' => $realized,
                'percent' => $planned > 0 ? round($realized / $planned * 100, 1) : 0.0,
                'income_budget' => $sum('pendapatan', 'budget'),
                'income_realized' => $sum('pendapatan', 'realized'),
                'financing_budget' => $sum('pembiayaan', 'budget'),
                'financing_realized' => $sum('pembiayaan', 'realized'),
            ];
        });
    }

    /**
     * @return array{title:string,description:string,cards:array<int,array{label:string,value:string}>,charts:array<int,array<string,mixed>>,table:array{headers:array<int,string>,rows:array<int,array<int,mixed>>}}
     */
    public function forKind(string $kind): array
    {
        return match ($kind) {
            'gender' => $this->gender(),
            'pendidikan' => $this->grouped('Data Pendidikan', 'education', 'Pendidikan Terakhir', 'Tingkat pendidikan terakhir penduduk.', 'bar'),
            'pekerjaan' => $this->grouped('Data Pekerjaan', 'occupation', 'Pekerjaan', '10 pekerjaan terbanyak penduduk.', 'bar', 10),
            'umur' => $this->ageGroups(),
            'wilayah' => $this->byRegion(),
            'rt-rw' => $this->byRtRw(),
            'grafik' => $this->overviewCharts(),
            'pelayanan' => $this->services(),
            'pengaduan' => $this->complaints(),
            'pembangunan' => $this->development(),
            default => $this->population(),
        };
    }

    private function population(): array
    {
        $o = $this->overview();
        $age = $this->ageBuckets();

        return [
            'title' => 'Statistik Penduduk',
            'description' => 'Ringkasan jumlah penduduk Desa Penambangan (data demo, agregat).',
            'cards' => [
                ['label' => 'Total Penduduk', 'value' => number_format($o['population'], 0, ',', '.')],
                ['label' => 'Laki-laki', 'value' => number_format($o['male'], 0, ',', '.')],
                ['label' => 'Perempuan', 'value' => number_format($o['female'], 0, ',', '.')],
                ['label' => 'Kepala Keluarga (KK)', 'value' => number_format($o['families'], 0, ',', '.')],
                ['label' => 'Jumlah RW', 'value' => (string) $o['rw']],
                ['label' => 'Jumlah RT', 'value' => (string) $o['rt']],
            ],
            'charts' => [
                ['type' => 'doughnut', 'title' => 'Jenis Kelamin', 'labels' => ['Laki-laki', 'Perempuan'], 'data' => [$o['male'], $o['female']]],
                ['type' => 'bar', 'title' => 'Kelompok Umur', 'labels' => array_keys($age['total']), 'data' => array_values($age['total'])],
            ],
            'table' => [
                'headers' => ['Kelompok Umur', 'Laki-laki', 'Perempuan', 'Jumlah'],
                'rows' => collect($age['total'])->map(fn ($total, $label) => [$label, $age['L'][$label], $age['P'][$label], $total])->values()->all(),
            ],
        ];
    }

    private function gender(): array
    {
        $o = $this->overview();
        $rows = Resident::active()->selectRaw('rw, gender, count(*) as total')->groupBy('rw', 'gender')->orderBy('rw')->get();
        $byRw = [];
        foreach ($rows as $row) {
            $byRw[$row->rw][$row->gender] = (int) $row->total;
        }

        return [
            'title' => 'Data Jenis Kelamin',
            'description' => 'Komposisi penduduk berdasarkan jenis kelamin.',
            'cards' => [
                ['label' => 'Laki-laki', 'value' => number_format($o['male'], 0, ',', '.')],
                ['label' => 'Perempuan', 'value' => number_format($o['female'], 0, ',', '.')],
            ],
            'charts' => [
                ['type' => 'doughnut', 'title' => 'Komposisi', 'labels' => ['Laki-laki', 'Perempuan'], 'data' => [$o['male'], $o['female']]],
                ['type' => 'bar', 'title' => 'Per RW', 'labels' => array_map(fn ($rw) => 'RW '.$rw, array_keys($byRw)), 'data' => array_map(fn ($v) => array_sum($v), array_values($byRw))],
            ],
            'table' => [
                'headers' => ['RW', 'Laki-laki', 'Perempuan', 'Jumlah'],
                'rows' => collect($byRw)->map(fn ($v, $rw) => ['RW '.$rw, $v['L'] ?? 0, $v['P'] ?? 0, array_sum($v)])->values()->all(),
            ],
        ];
    }

    private function grouped(string $title, string $column, string $header, string $description, string $chart, ?int $limit = null): array
    {
        $rows = Resident::active()->whereNotNull($column)->selectRaw("{$column} as label, count(*) as total")
            ->groupBy($column)->orderByDesc('total')->when($limit, fn ($q) => $q->limit($limit))->get();

        return [
            'title' => $title,
            'description' => $description,
            'cards' => [['label' => 'Kategori', 'value' => (string) $rows->count()], ['label' => 'Total Tercatat', 'value' => number_format((int) $rows->sum('total'), 0, ',', '.')]],
            'charts' => [['type' => $chart, 'title' => $title, 'labels' => $rows->pluck('label')->all(), 'data' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all(), 'horizontal' => true]],
            'table' => ['headers' => [$header, 'Jumlah'], 'rows' => $rows->map(fn ($r) => [$r->label, (int) $r->total])->all()],
        ];
    }

    private function ageGroups(): array
    {
        $age = $this->ageBuckets();
        $labels = array_keys($age['total']);

        return [
            'title' => 'Data Kelompok Umur',
            'description' => 'Piramida sederhana penduduk menurut kelompok umur dan jenis kelamin.',
            'cards' => [['label' => 'Kelompok Terbesar', 'value' => (string) (array_search(max($age['total']), $age['total'], true) ?: '-')]],
            'charts' => [[
                'type' => 'stacked',
                'title' => 'Kelompok Umur per Jenis Kelamin',
                'labels' => $labels,
                'series' => [['label' => 'Laki-laki', 'data' => array_values($age['L'])], ['label' => 'Perempuan', 'data' => array_values($age['P'])]],
            ]],
            'table' => [
                'headers' => ['Kelompok Umur', 'Laki-laki', 'Perempuan', 'Jumlah'],
                'rows' => collect($age['total'])->map(fn ($total, $label) => [$label, $age['L'][$label], $age['P'][$label], $total])->values()->all(),
            ],
        ];
    }

    private function byRegion(): array
    {
        $rows = Resident::active()->selectRaw('dusun, count(*) as total')->whereNotNull('dusun')->groupBy('dusun')->orderBy('dusun')->get();
        $families = Family::selectRaw('dusun, count(*) as total')->whereNotNull('dusun')->groupBy('dusun')->pluck('total', 'dusun');

        return [
            'title' => 'Data Per Wilayah (Dusun)',
            'description' => 'Jumlah penduduk dan kepala keluarga per dusun.',
            'cards' => [['label' => 'Jumlah Dusun', 'value' => (string) $rows->count()]],
            'charts' => [['type' => 'bar', 'title' => 'Penduduk per Dusun', 'labels' => $rows->pluck('dusun')->all(), 'data' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all()]],
            'table' => ['headers' => ['Dusun', 'Penduduk', 'KK'], 'rows' => $rows->map(fn ($r) => [$r->dusun, (int) $r->total, (int) ($families[$r->dusun] ?? 0)])->all()],
        ];
    }

    private function byRtRw(): array
    {
        $rows = Resident::active()->selectRaw('rw, rt, gender, count(*) as total')->groupBy('rw', 'rt', 'gender')->orderBy('rw')->orderBy('rt')->get();
        $families = Family::selectRaw('rw, rt, count(*) as total')->groupBy('rw', 'rt')->get()->mapWithKeys(fn ($f) => [$f->rw.'-'.$f->rt => (int) $f->total]);

        $grid = [];
        foreach ($rows as $row) {
            $key = $row->rw.'-'.$row->rt;
            $grid[$key]['rw'] = $row->rw;
            $grid[$key]['rt'] = $row->rt;
            $grid[$key][$row->gender] = (int) $row->total;
        }

        $table = collect($grid)->map(fn ($g, $key) => ['RW '.$g['rw'], 'RT '.$g['rt'], $g['L'] ?? 0, $g['P'] ?? 0, ($g['L'] ?? 0) + ($g['P'] ?? 0), $families[$key] ?? 0])->values();

        return [
            'title' => 'Data Per RT/RW',
            'description' => 'Sebaran penduduk per RT dan RW (agregat).',
            'cards' => [['label' => 'Jumlah RT/RW Tercatat', 'value' => (string) $table->count()]],
            'charts' => [['type' => 'bar', 'title' => 'Penduduk per RT/RW', 'labels' => $table->map(fn ($r) => "{$r[0]}/{$r[1]}")->all(), 'data' => $table->map(fn ($r) => $r[4])->all()]],
            'table' => ['headers' => ['RW', 'RT', 'Laki-laki', 'Perempuan', 'Jumlah', 'KK'], 'rows' => $table->all()],
        ];
    }

    private function overviewCharts(): array
    {
        $population = $this->population();
        $education = $this->grouped('Pendidikan', 'education', 'Pendidikan', '', 'bar');
        $occupation = $this->grouped('Pekerjaan', 'occupation', 'Pekerjaan', '', 'bar', 8);

        return [
            'title' => 'Grafik Penduduk',
            'description' => 'Ikhtisar grafik kependudukan Desa Penambangan.',
            'cards' => $population['cards'],
            'charts' => [...$population['charts'], $education['charts'][0], $occupation['charts'][0]],
            'table' => $population['table'],
        ];
    }

    private function services(): array
    {
        $months = Series::months(8);
        $letters = LetterRequest::with('letterType:id,name')->get(['id', 'letter_type_id', 'status', 'submitted_at', 'completed_at']);
        $byType = $letters->groupBy(fn ($l) => $l->letterType?->name ?? 'Lainnya')->map->count()->sortDesc();
        $byStatus = $letters->groupBy('status')->map->count();
        $done = $letters->filter(fn ($l) => $l->completed_at && $l->submitted_at);
        $avgDays = $done->isNotEmpty() ? round($done->avg(fn ($l) => $l->submitted_at->diffInHours($l->completed_at) / 24), 1) : 0;

        $statusLabels = ['submitted' => 'Diajukan', 'verified' => 'Diverifikasi', 'processing' => 'Diproses', 'needs_revision' => 'Perlu Perbaikan', 'approved' => 'Disetujui', 'completed' => 'Selesai', 'rejected' => 'Ditolak'];

        return [
            'title' => 'Statistik Pelayanan',
            'description' => 'Ringkasan permohonan surat/layanan desa (agregat, tanpa data pemohon).',
            'cards' => [
                ['label' => 'Total Permohonan', 'value' => (string) $letters->count()],
                ['label' => 'Selesai', 'value' => (string) ($byStatus['completed'] ?? 0)],
                ['label' => 'Rata-rata Waktu Selesai', 'value' => $avgDays.' hari'],
            ],
            'charts' => [
                ['type' => 'bar', 'title' => 'Permohonan per Jenis Layanan', 'labels' => $byType->keys()->all(), 'data' => $byType->values()->all(), 'horizontal' => true],
                ['type' => 'doughnut', 'title' => 'Status Permohonan', 'labels' => collect($statusLabels)->only($byStatus->keys()->all())->values()->all(), 'data' => collect($statusLabels)->keys()->filter(fn ($k) => isset($byStatus[$k]))->map(fn ($k) => $byStatus[$k])->values()->all()],
                ['type' => 'line', 'title' => 'Tren Permohonan 8 Bulan', 'labels' => Series::labels($months), 'data' => Series::countByMonth($letters->pluck('submitted_at'), $months)],
            ],
            'table' => ['headers' => ['Jenis Layanan', 'Jumlah'], 'rows' => $byType->map(fn ($v, $k) => [$k, $v])->values()->all()],
        ];
    }

    private function complaints(): array
    {
        $months = Series::months(8);
        $complaints = Complaint::get(['id', 'category', 'status', 'submitted_at']);
        $byCategory = $complaints->groupBy('category')->map->count()->sortDesc();
        $byStatus = $complaints->groupBy('status')->map->count();
        $statusLabels = ['open' => 'Terbuka', 'in_progress' => 'Diproses', 'resolved' => 'Terselesaikan', 'closed' => 'Ditutup'];

        return [
            'title' => 'Statistik Pengaduan',
            'description' => 'Ringkasan pengaduan masyarakat (agregat, tanpa identitas pelapor).',
            'cards' => [
                ['label' => 'Total Pengaduan', 'value' => (string) $complaints->count()],
                ['label' => 'Terselesaikan', 'value' => (string) (($byStatus['resolved'] ?? 0) + ($byStatus['closed'] ?? 0))],
                ['label' => 'Masih Berjalan', 'value' => (string) (($byStatus['open'] ?? 0) + ($byStatus['in_progress'] ?? 0))],
            ],
            'charts' => [
                ['type' => 'bar', 'title' => 'Pengaduan per Kategori', 'labels' => $byCategory->keys()->map(fn ($c) => \App\Http\Controllers\ComplaintController::CATEGORIES[$c] ?? ucfirst((string) $c))->all(), 'data' => $byCategory->values()->all(), 'horizontal' => true],
                ['type' => 'doughnut', 'title' => 'Status Pengaduan', 'labels' => collect($statusLabels)->only($byStatus->keys()->all())->values()->all(), 'data' => collect($statusLabels)->keys()->filter(fn ($k) => isset($byStatus[$k]))->map(fn ($k) => $byStatus[$k])->values()->all()],
                ['type' => 'line', 'title' => 'Tren Pengaduan 8 Bulan', 'labels' => Series::labels($months), 'data' => Series::countByMonth($complaints->pluck('submitted_at'), $months)],
            ],
            'table' => ['headers' => ['Kategori', 'Jumlah'], 'rows' => $byCategory->map(fn ($v, $k) => [\App\Http\Controllers\ComplaintController::CATEGORIES[$k] ?? ucfirst((string) $k), $v])->values()->all()],
        ];
    }

    private function development(): array
    {
        $programs = VillageProgram::with(['developmentProgresses', 'budgetRealizations'])->orderBy('name')->get();
        $rows = $programs->map(function ($p) {
            $progress = (int) ($p->developmentProgresses->first()?->percentage ?? 0);
            $realized = (float) $p->budgetRealizations->where('type', 'expense')->sum('realized_amount');

            return ['name' => $p->name, 'progress' => $progress, 'planned' => (float) $p->budget_planned, 'realized' => $realized, 'status' => $p->status];
        });

        $statusLabels = ['planned' => 'Rencana', 'ongoing' => 'Berjalan', 'completed' => 'Selesai', 'delayed' => 'Terhambat'];

        return [
            'title' => 'Statistik Pembangunan',
            'description' => 'Progres fisik dan realisasi anggaran program pembangunan desa.',
            'cards' => [
                ['label' => 'Jumlah Program', 'value' => (string) $rows->count()],
                ['label' => 'Rata-rata Progres', 'value' => ($rows->isNotEmpty() ? round($rows->avg('progress')) : 0).'%'],
                ['label' => 'Total Anggaran Program', 'value' => 'Rp '.number_format($rows->sum('planned'), 0, ',', '.')],
            ],
            'charts' => [
                ['type' => 'bar', 'title' => 'Progres per Program (%)', 'labels' => $rows->pluck('name')->all(), 'data' => $rows->pluck('progress')->all(), 'horizontal' => true],
                ['type' => 'doughnut', 'title' => 'Status Program', 'labels' => array_values($statusLabels), 'data' => array_map(fn ($k) => $rows->where('status', $k)->count(), array_keys($statusLabels))],
            ],
            'table' => [
                'headers' => ['Program', 'Progres', 'Anggaran', 'Realisasi'],
                'rows' => $rows->map(fn ($r) => [$r['name'], $r['progress'].'%', 'Rp '.number_format($r['planned'], 0, ',', '.'), 'Rp '.number_format($r['realized'], 0, ',', '.')])->all(),
            ],
        ];
    }

    /** @return array{L:array<string,int>,P:array<string,int>,total:array<string,int>} */
    private function ageBuckets(): array
    {
        $result = ['L' => [], 'P' => [], 'total' => []];
        foreach (array_keys(self::AGE_BUCKETS) as $label) {
            $result['L'][$label] = 0;
            $result['P'][$label] = 0;
            $result['total'][$label] = 0;
        }

        $today = now();

        Resident::active()->whereNotNull('birth_date')->select('gender', 'birth_date')->orderBy('id')->chunk(500, function ($residents) use (&$result, $today) {
            foreach ($residents as $resident) {
                $age = (int) floor($resident->birth_date->diffInYears($today)); // Carbon 3 mengembalikan float
                foreach (self::AGE_BUCKETS as $label => [$min, $max]) {
                    if ($age >= $min && $age <= $max) {
                        $gender = $resident->gender === 'P' ? 'P' : 'L';
                        $result[$gender][$label]++;
                        $result['total'][$label]++;
                        break;
                    }
                }
            }
        });

        return $result;
    }
}
