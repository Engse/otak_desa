<?php

namespace App\Services;

use App\Contracts\AiProviderInterface;
use App\Models\ApbdesItem;
use App\Models\Complaint;
use App\Models\DevelopmentProgress;
use App\Models\DocumentAlert;
use App\Models\LetterRequest;
use App\Models\News;
use App\Models\VillageProgram;
use App\Support\Series;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/**
 * DESA MONITORING AI.
 * Semua "insight" dihitung dari data terstruktur (aturan + statistik), BUKAN
 * ditebak model bahasa. AiProvider hanya menyusun narasi dari fakta tersebut.
 * Hasil selalu berlabel "Insight AI / bahan pertimbangan" - bukan keputusan
 * administratif.
 */
class InsightService
{
    public const LABEL = 'Insight AI / bahan pertimbangan — bukan keputusan administratif';

    public function __construct(
        private AiProviderInterface $ai,
        private StatisticsService $stats,
    ) {
    }

    /** @return Collection<int, array<string, mixed>> */
    public function programRows(): Collection
    {
        return VillageProgram::with(['developmentProgresses', 'budgetRealizations'])->orderBy('name')->get()->map(function (VillageProgram $p) {
            $progress = (int) ($p->developmentProgresses->first()?->percentage ?? 0);
            $planned = (float) $p->budget_planned;
            $realized = (float) $p->budgetRealizations->where('type', 'expense')->sum('realized_amount');
            $realizedPct = $planned > 0 ? round($realized / $planned * 100, 1) : 0.0;

            $elapsed = null;
            if ($p->start_date && $p->end_date && $p->end_date->gt($p->start_date)) {
                $elapsed = (int) min(100, max(0, round($p->start_date->diffInDays(now(), false) / max(1, $p->start_date->diffInDays($p->end_date)) * 100)));
            }

            $active = in_array($p->status, ['ongoing', 'delayed'], true);
            $lastReport = $p->developmentProgresses->first()?->reported_at;

            return [
                'id' => $p->id,
                'name' => $p->name,
                'status' => $p->status,
                'progress' => $progress,
                'planned' => $planned,
                'realized' => $realized,
                'realized_pct' => $realizedPct,
                'elapsed_pct' => $elapsed,
                'late_risk' => $active && $elapsed !== null && ($elapsed - $progress) >= 20,
                'budget_mismatch' => $planned > 0 && ($realizedPct - $progress) >= 25,
                'stale_report' => $active && (! $lastReport || $lastReport->lt(now()->subDays(30))),
            ];
        });
    }

    /**
     * Jumlah permohonan yang melewati SLA. Mendelegasikan ke ServiceSla agar seluruh aplikasi memakai satu definisi
     * (status "Perlu Perbaikan" tidak dihitung: waktu tunggu ada pada pemohon).
     */
    public function slaBreaches(): int
    {
        return app(ServiceSla::class)->overdueCount();
    }

    /**
     * Insight untuk dashboard Kepala Desa.
     *
     * @return array<int, array{level:string,icon:string,text:string}>
     */
    public function kadesInsights(): array
    {
        $insights = [];
        $rows = $this->programRows();

        $sla = $this->slaBreaches();
        $insights[] = $sla > 0
            ? ['level' => 'warning', 'icon' => 'alarm-clock', 'text' => "{$sla} pelayanan melewati SLA."]
            : ['level' => 'success', 'icon' => 'check-circle-2', 'text' => 'Tidak ada pelayanan yang melewati SLA.'];

        $active = $rows->whereIn('status', ['ongoing', 'delayed']);
        if ($active->isNotEmpty()) {
            $insights[] = ['level' => 'info', 'icon' => 'hard-hat', 'text' => 'Realisasi program pembangunan rata-rata '.round($active->avg('progress')).'% dari '.$active->count().' program berjalan.'];
        }

        $late = $rows->where('late_risk', true);
        if ($late->isNotEmpty()) {
            $names = $late->take(2)->pluck('name')->implode(', ');
            $insights[] = ['level' => 'warning', 'icon' => 'timer-off', 'text' => $late->count().' program berisiko terlambat (progres tertinggal dari jadwal): '.$names.($late->count() > 2 ? ', dll.' : '').'.'];
        }

        $missingDocs = DocumentAlert::active()->count();
        if ($missingDocs > 0) {
            $insights[] = ['level' => 'warning', 'icon' => 'file-warning', 'text' => "{$missingDocs} dokumen program belum tersedia atau perlu dilengkapi."];
        }

        if ($rise = $this->complaintRise()) {
            $insights[] = ['level' => 'warning', 'icon' => 'trending-up', 'text' => "Pengaduan bidang {$rise['label']} meningkat dari {$rise['previous']} menjadi {$rise['current']} pada bulan {$rise['month']}."];
        }

        $budget = $this->stats->budgetSummary();
        if ($budget['planned'] > 0) {
            $insights[] = ['level' => 'info', 'icon' => 'wallet', 'text' => 'Realisasi belanja APBDes '.$budget['year'].' mencapai '.$budget['percent'].'% (Rp '.number_format($budget['realized'], 0, ',', '.').' dari Rp '.number_format($budget['planned'], 0, ',', '.').').'];
        }

        $lastNews = News::published()->max('published_at');
        if ($lastNews) {
            $daysSince = (int) Carbon::parse($lastNews)->diffInDays(now());
            if ($daysSince >= 14) {
                $insights[] = ['level' => 'info', 'icon' => 'newspaper', 'text' => "Belum ada berita baru selama {$daysSince} hari. Pertimbangkan mempublikasikan kegiatan terbaru."];
            }
        }

        return $insights;
    }

    /** @return array<string, mixed> data terstruktur (tanpa data pribadi) untuk narasi AI */
    public function facts(string $topic): array
    {
        return match ($topic) {
            'pembangunan' => $this->developmentFacts(),
            'anggaran' => $this->budgetFacts(),
            'pelayanan' => $this->serviceFacts(),
            'pengaduan' => $this->complaintFacts(),
            default => $this->generalFacts(),
        };
    }

    /** @return array<string, mixed> */
    public function analyze(string $topic): array
    {
        $topic = in_array($topic, ['pembangunan', 'anggaran', 'pelayanan', 'pengaduan', 'umum'], true) ? $topic : 'umum';
        $facts = $this->facts($topic);
        $result = $this->ai->analyzeMonitoring($topic, $facts);

        return $result + [
            'topic' => $topic,
            'label' => self::LABEL,
            'provider' => $this->ai->name(),
            'is_mock' => $this->ai->isMock(),
            'generated_at' => now()->translatedFormat('d F Y H:i'),
        ];
    }

    /** Pemetaan pertanyaan bahasa alami ke topik dashboard. */
    public function topicFromQuestion(string $question): string
    {
        $q = mb_strtolower($question);
        $map = [
            'pembangunan' => ['bangun', 'program', 'progres', 'progress', 'proyek', 'jalan', 'fisik'],
            'anggaran' => ['anggaran', 'apbdes', 'realisasi', 'dana', 'belanja', 'pendapatan', 'keuangan'],
            'pelayanan' => ['layan', 'surat', 'sla', 'permohonan', 'antrean', 'antrian'],
            'pengaduan' => ['adu', 'keluhan', 'laporan warga'],
        ];

        foreach ($map as $topic => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($q, $keyword)) {
                    return $topic;
                }
            }
        }

        return 'umum';
    }

    /** @return array<string, mixed> */
    private function developmentFacts(): array
    {
        $rows = $this->programRows();
        $active = $rows->whereIn('status', ['ongoing', 'delayed']);
        $avg = $active->isNotEmpty() ? round($active->avg('progress'), 1) : 0;

        $months = Series::months(4);
        $reports = DevelopmentProgress::get(['percentage', 'reported_at']);
        $monthly = [];
        foreach ($months as $m) {
            $inMonth = $reports->filter(fn ($r) => $r->reported_at && $r->reported_at->format('Y-m') === $m->format('Y-m'));
            $monthly[] = $inMonth->isNotEmpty() ? round($inMonth->avg('percentage'), 1) : null;
        }
        $known = array_values(array_filter($monthly, fn ($v) => $v !== null));
        $trend = count($known) >= 2
            ? 'Rata-rata progres yang dilaporkan '.(end($known) >= $known[0] ? 'naik' : 'turun').' dari '.$known[0].'% menjadi '.end($known).'% dalam '.count($known).' bulan pelaporan terakhir.'
            : 'Belum cukup laporan progres bulanan untuk menyimpulkan tren.';

        $findings = ['Terdapat '.$rows->count().' program, '.$active->count().' di antaranya sedang berjalan dengan rata-rata progres '.$avg.'%.'];
        foreach ($rows->where('late_risk', true) as $r) {
            $findings[] = "\"{$r['name']}\": progres {$r['progress']}% tertinggal dari jadwal yang telah berjalan {$r['elapsed_pct']}%.";
        }
        foreach ($rows->where('budget_mismatch', true) as $r) {
            $findings[] = "\"{$r['name']}\": realisasi anggaran {$r['realized_pct']}% jauh di atas progres fisik {$r['progress']}%.";
        }

        return [
            'headline' => "Progres pembangunan: rata-rata {$avg}% pada {$active->count()} program berjalan.",
            'kpi_lines' => ["Program: {$rows->count()}", "Berjalan: {$active->count()}", "Rata-rata progres: {$avg}%"],
            'findings' => $findings,
            'trend' => $trend,
            'risks' => array_merge(
                $rows->where('late_risk', true)->map(fn ($r) => "Risiko keterlambatan: {$r['name']}")->values()->all(),
                $rows->where('stale_report', true)->map(fn ($r) => "Belum ada laporan progres 30 hari terakhir: {$r['name']}")->values()->all()
            ),
            'suggestions' => array_values(array_filter([
                $rows->where('late_risk', true)->isNotEmpty() ? 'Tinjau jadwal dan kendala lapangan pada program yang tertinggal, lalu tetapkan tenggat perbaikan.' : null,
                $rows->where('stale_report', true)->isNotEmpty() ? 'Minta penanggung jawab memperbarui laporan progres program yang belum dilaporkan >30 hari.' : null,
                $rows->where('budget_mismatch', true)->isNotEmpty() ? 'Cocokkan realisasi anggaran dengan bukti progres fisik sebelum pencairan berikutnya.' : null,
            ])),
            'data' => ['programs' => $rows->map(fn ($r) => Arr::only($r, ['name', 'status', 'progress', 'realized_pct', 'elapsed_pct']))->all()],
        ];
    }

    /** @return array<string, mixed> */
    private function budgetFacts(): array
    {
        $b = $this->stats->budgetSummary();
        $items = ApbdesItem::where('year', $b['year'])->where('component', 'belanja')->get();
        $low = $items->filter(fn ($i) => $i->budget > 0 && $i->percentage < 50);

        return [
            'headline' => "Realisasi belanja APBDes {$b['year']} {$b['percent']}%.",
            'kpi_lines' => [
                'Anggaran belanja: Rp '.number_format($b['planned'], 0, ',', '.'),
                'Realisasi belanja: Rp '.number_format($b['realized'], 0, ',', '.'),
                'Persentase: '.$b['percent'].'%',
            ],
            'findings' => array_values(array_filter([
                'Realisasi belanja Rp '.number_format($b['realized'], 0, ',', '.').' dari anggaran Rp '.number_format($b['planned'], 0, ',', '.').' ('.$b['percent'].'%).',
                $low->isNotEmpty() ? $low->count().' pos belanja realisasinya di bawah 50%: '.$low->take(3)->pluck('name')->implode('; ').'.' : null,
            ])),
            'trend' => 'Realisasi dibandingkan pagu: '.($b['percent'] >= 60 ? 'sesuai/lebih cepat dari' : 'lebih lambat dari').' rata-rata serapan yang lazim pada triwulan ketiga (acuan umum ±60-75%).',
            'risks' => $low->take(3)->map(fn ($i) => "Serapan rendah: {$i->name} ({$i->percentage}%)")->values()->all(),
            'suggestions' => $low->isNotEmpty() ? ['Periksa hambatan pelaksanaan pada pos belanja berserapan rendah agar tidak menumpuk di akhir tahun.'] : ['Pertahankan ritme realisasi dan pastikan dokumentasi pertanggungjawaban lengkap.'],
            'data' => $b,
        ];
    }

    /** @return array<string, mixed> */
    private function serviceFacts(): array
    {
        $months = Series::months(4);
        $letters = LetterRequest::with('letterType:id,name')->get(['id', 'letter_type_id', 'status', 'submitted_at', 'completed_at']);
        $series = Series::countByMonth($letters->pluck('submitted_at'), $months);
        $sla = $this->slaBreaches();
        $done = $letters->filter(fn ($l) => $l->completed_at && $l->submitted_at);
        $avg = $done->isNotEmpty() ? round($done->avg(fn ($l) => $l->submitted_at->diffInHours($l->completed_at) / 24), 1) : 0;
        $top = $letters->groupBy(fn ($l) => $l->letterType?->name ?? 'Lainnya')->map->count()->sortDesc()->keys()->first();

        return [
            'headline' => "Pelayanan: {$letters->count()} permohonan, {$sla} melewati SLA.",
            'kpi_lines' => ['Total permohonan: '.$letters->count(), "Melewati SLA: {$sla}", "Rata-rata waktu selesai: {$avg} hari"],
            'findings' => array_values(array_filter([
                $letters->count().' permohonan tercatat; '.$letters->where('status', 'completed')->count().' selesai.',
                $top ? "Layanan terbanyak: {$top}." : null,
                $sla > 0 ? "{$sla} permohonan melewati batas waktu layanan (SLA)." : null,
            ])),
            'trend' => 'Permohonan 4 bulan terakhir: '.implode(', ', $series).' (lama ke baru).',
            'risks' => $sla > 0 ? ["{$sla} permohonan berisiko menurunkan kepuasan warga karena melewati SLA."] : [],
            'suggestions' => $sla > 0 ? ['Prioritaskan penyelesaian permohonan yang melewati SLA dan hubungi pemohon yang berkasnya perlu perbaikan.'] : ['Pertahankan kecepatan layanan.'],
            'data' => ['monthly' => $series, 'avg_days' => $avg, 'sla_breaches' => $sla],
        ];
    }

    /** @return array<string, mixed> */
    private function complaintFacts(): array
    {
        $complaints = Complaint::get(['id', 'category', 'status', 'priority', 'submitted_at']);
        $open = $complaints->whereIn('status', ['open', 'in_progress']);
        $oldest = $open->min('submitted_at');
        $rise = $this->complaintRise();
        $series = Series::countByMonth($complaints->pluck('submitted_at'), Series::months(4));

        return [
            'headline' => 'Pengaduan: '.$complaints->count().' masuk, '.$open->count().' belum selesai.',
            'kpi_lines' => ['Total: '.$complaints->count(), 'Belum selesai: '.$open->count(), 'Prioritas tinggi aktif: '.$open->where('priority', 'high')->count()],
            'findings' => array_values(array_filter([
                $complaints->whereIn('status', ['resolved', 'closed'])->count().' pengaduan telah diselesaikan.',
                $oldest ? 'Pengaduan terbuka tertua berumur '.(int) Carbon::parse($oldest)->diffInDays(now()).' hari.' : null,
                $rise ? "Kategori {$rise['label']} meningkat dari {$rise['previous']} menjadi {$rise['current']} bulan ini." : null,
            ])),
            'trend' => 'Pengaduan 4 bulan terakhir: '.implode(', ', $series).' (lama ke baru).',
            'risks' => $open->where('priority', 'high')->isNotEmpty() ? ['Terdapat pengaduan prioritas tinggi yang belum selesai.'] : [],
            'suggestions' => array_values(array_filter([
                $open->isNotEmpty() ? 'Tetapkan disposisi dan tenggat untuk pengaduan yang belum selesai.' : null,
                $rise ? "Kaji akar masalah kategori {$rise['label']} (mis. lewat kunjungan lapangan)." : null,
            ])),
            'data' => ['monthly' => $series],
        ];
    }

    /** @return array<string, mixed> */
    private function generalFacts(): array
    {
        $insights = collect($this->kadesInsights());

        return [
            'headline' => 'Ringkasan kondisi desa berdasarkan data yang tersedia.',
            'kpi_lines' => $insights->pluck('text')->take(3)->all(),
            'findings' => $insights->pluck('text')->all(),
            'trend' => 'Lihat analisis per topik (pembangunan, anggaran, pelayanan, pengaduan) untuk tren terperinci.',
            'risks' => $insights->where('level', 'warning')->pluck('text')->values()->all(),
            'suggestions' => ['Tindak lanjuti butir bertanda peringatan terlebih dahulu.'],
            'data' => [],
        ];
    }

    /** @return array{label:string,previous:int,current:int,month:string}|null */
    private function complaintRise(): ?array
    {
        $thisMonth = now()->startOfMonth();
        $lastMonth = $thisMonth->copy()->subMonth();

        $complaints = Complaint::where('submitted_at', '>=', $lastMonth)->get(['category', 'submitted_at']);
        $current = $complaints->filter(fn ($c) => $c->submitted_at >= $thisMonth)->groupBy('category')->map->count();
        $previous = $complaints->filter(fn ($c) => $c->submitted_at < $thisMonth)->groupBy('category')->map->count();

        $best = null;
        foreach ($current as $category => $count) {
            $before = (int) ($previous[$category] ?? 0);
            $delta = $count - $before;
            if ($delta >= 1 && ($best === null || $delta > $best['delta'])) {
                $best = [
                    'delta' => $delta,
                    'label' => mb_strtolower(explode(' & ', \App\Http\Controllers\ComplaintController::CATEGORIES[$category] ?? ucfirst((string) $category))[0]),
                    'previous' => $before,
                    'current' => (int) $count,
                    'month' => $thisMonth->translatedFormat('F'),
                ];
            }
        }

        return $best ? Arr::except($best, ['delta']) : null;
    }
}
