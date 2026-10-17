<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\Disposition;
use App\Models\Document;
use App\Models\DocumentAlert;
use App\Models\LetterRequest;
use App\Models\News;
use App\Models\Resident;
use App\Models\ServiceQueue;
use App\Models\User;
use App\Models\VillageEvent;
use App\Models\VillageProgram;
use Closure;
use Illuminate\Support\Collection;

/**
 * Dashboard staf per role: KPI, aksi cepat, dan "Tugas Saya".
 *
 * Aturan:
 *  - Setiap KPI/aksi punya izin ('perm'). Yang tidak boleh dibuka pengguna TIDAK ditampilkan dan
 *    nilainya TIDAK dihitung (nilai berupa Closure yang dievaluasi setelah penyaringan).
 *  - Setiap KPI menautkan ke daftar yang sudah terfilter (bukan halaman kosong).
 *  - Semua angka berasal dari database; tidak ada angka tetap.
 *
 * Profil dipilih dari slug jabatan (staff_roles.slug). Kepala Desa memakai dashboard terpisah (kades.dashboard).
 */
class DashboardProfile
{
    public function __construct(private readonly ServiceSla $sla, private readonly DataQualityService $quality)
    {
    }

    /**
     * @return array{key: string, title: string, subtitle: string, kpis: array<int, array<string, mixed>>, quick: array<int, array<string, mixed>>, tasks: Collection}
     */
    public function for(User $user): array
    {
        $slug = $user->staffRole?->slug;

        $profile = match ($slug) {
            'sekretaris-desa', 'staff-administrasi', 'kaur-umum-perencanaan' => $this->sekretariat(),
            'staff-pelayanan', 'kasi-kesra-pelayanan', 'kasi-pemerintahan' => $this->pelayanan(),
            'operator-sid' => $this->database(),
            'staff-pembangunan' => $this->pembangunan(),
            'kaur-keuangan' => $this->keuangan(),
            'operator-berita' => $this->berita(),
            'admin' => $this->sistem(),
            'ppid' => $this->ppid(),
            default => $this->umum(),
        };

        return [
            'key' => $profile['key'],
            'title' => $profile['title'],
            'subtitle' => $profile['subtitle'],
            'kpis' => $this->resolve($user, $profile['kpis']),
            'quick' => $this->resolve($user, $profile['quick'], false),
            'tasks' => $this->tasks($user),
        ];
    }

    /** Disposisi yang ditugaskan kepada pengguna dan belum selesai (terdekat tenggatnya lebih dulu). */
    public function tasks(User $user): Collection
    {
        return Disposition::with('fromUser:id,name')
            ->where('to_user_id', $user->id)
            ->whereIn('status', ['pending', 'in_progress'])
            ->orderByRaw('due_date IS NULL')->orderBy('due_date')->latest('id')
            ->limit(6)->get();
    }

    // ---------------------------------------------------------------- profil

    private function sekretariat(): array
    {
        return [
            'key' => 'sekretariat', 'title' => 'Dashboard Sekretariat & Administrasi',
            'subtitle' => 'Disposisi, dokumen, agenda kantor, dan pekerjaan administrasi.',
            'kpis' => [
                $this->kpi('Disposisi untuk saya', 'send', '#1d6fd6', 'staff.kantor.disposisi.index', [], null,
                    fn () => Disposition::where('to_user_id', auth()->id())->whereIn('status', ['pending', 'in_progress'])->count()),
                $this->kpi('Disposisi tertunda (semua)', 'inbox', '#f59e0b', 'staff.kantor.disposisi.index', [], null,
                    fn () => Disposition::where('status', 'pending')->count()),
                $this->kpi('Pengajuan surat belum selesai', 'file-text', '#0fb4cf', 'staff.pelayanan.index', ['status' => 'open'], 'service.manage',
                    fn () => LetterRequest::whereIn('status', ServiceSla::OPEN)->count()),
                $this->kpi('Dokumen desa', 'folder-open', '#6366f1', 'staff.knowledge.index', [], 'document.view',
                    fn () => Document::count()),
                $this->kpi('Agenda 7 hari ke depan', 'calendar-days', '#10b981', 'staff.kantor.kalender.index', [], null,
                    fn () => VillageEvent::whereBetween('start_at', [now(), now()->addDays(7)])->count()),
                $this->kpi('Penduduk (data demo)', 'users', '#7c5cff', 'staff.database.penduduk.index', [], 'resident.view',
                    fn () => Resident::active()->count()),
            ],
            'quick' => [
                $this->quick('Buat disposisi', 'send', 'staff.kantor.disposisi.create', [], null, true),
                $this->quick('Kalender kegiatan', 'calendar-days', 'staff.kantor.kalender.index'),
                $this->quick('Tambah dokumen', 'upload', 'staff.knowledge.create', [], 'document.upload'),
                $this->quick('Pengajuan surat', 'file-text', 'staff.pelayanan.index', ['status' => 'open'], 'service.manage'),
                $this->quick('Database Desa', 'database', 'staff.database.index', [], 'resident.view'),
            ],
        ];
    }

    private function pelayanan(): array
    {
        return [
            'key' => 'pelayanan', 'title' => 'Dashboard Pelayanan',
            'subtitle' => 'Antrean, permohonan surat, berkas yang perlu diperbaiki, dan batas waktu layanan (SLA).',
            'kpis' => [
                $this->kpi('Antrean menunggu hari ini', 'clock', '#f59e0b', 'staff.kantor.antrean.index', [], 'service.manage',
                    fn () => ServiceQueue::whereDate('queue_date', today())->where('status', 'waiting')->count()),
                $this->kpi('Permohonan baru', 'file-plus', '#0fb4cf', 'staff.pelayanan.index', ['status' => 'submitted'], 'service.manage',
                    fn () => LetterRequest::where('status', 'submitted')->count()),
                $this->kpi('Berkas perlu perbaikan', 'file-warning', '#f97316', 'staff.pelayanan.index', ['status' => 'needs_revision'], 'service.manage',
                    fn () => LetterRequest::where('status', 'needs_revision')->count()),
                $this->kpi('Sedang diproses', 'loader', '#1d6fd6', 'staff.pelayanan.index', ['status' => 'processing'], 'service.manage',
                    fn () => LetterRequest::where('status', 'processing')->count()),
                $this->kpi('Melewati SLA', 'timer-off', '#e11d48', 'staff.pelayanan.index', ['sla' => 'overdue'], 'service.manage',
                    fn () => $this->sla->overdueCount()),
                $this->kpi('Pengaduan belum selesai', 'megaphone', '#7c5cff', 'staff.kantor.pengaduan.index', ['status' => 'unresolved'], 'complaint.manage',
                    fn () => Complaint::whereIn('status', ['open', 'in_progress'])->count()),
            ],
            'quick' => [
                $this->quick('Verifikasi pengajuan', 'badge-check', 'staff.pelayanan.index', ['status' => 'submitted'], 'service.manage', true),
                $this->quick('Antrean hari ini', 'ticket', 'staff.kantor.antrean.index', [], 'service.manage'),
                $this->quick('Pengaduan', 'megaphone', 'staff.kantor.pengaduan.index', ['status' => 'unresolved'], 'complaint.manage'),
                $this->quick('Cari data penduduk', 'search', 'staff.database.penduduk.index', [], 'resident.view'),
                $this->quick('Arsip masyarakat', 'folder-open', 'staff.arsip.index', [], 'resident.view'),
            ],
        ];
    }

    private function database(): array
    {
        $summary = fn (string $key) => fn () => $this->quality->summary()[$key];

        return [
            'key' => 'database', 'title' => 'Dashboard Operator Database',
            'subtitle' => 'Kelengkapan, verifikasi, dan kualitas data penduduk & keluarga (data demo).',
            'kpis' => [
                $this->kpi('Penduduk aktif', 'users', '#1d6fd6', 'staff.database.penduduk.index', [], 'resident.view', $summary('residents')),
                $this->kpi('Kartu Keluarga', 'home', '#0fb4cf', 'staff.database.keluarga.index', [], 'resident.view', $summary('families')),
                $this->kpi('Perlu verifikasi', 'shield-question', '#f59e0b', 'staff.database.penduduk.index', ['data_status' => 'needs_verification'], 'resident.view', $summary('needs_verification')),
                $this->kpi('Field wajib kosong', 'file-warning', '#f97316', 'staff.database.penduduk.index', ['quality' => 'incomplete'], 'resident.view', $summary('incomplete')),
                $this->kpi('Potensi duplikat', 'copy', '#ef4444', 'staff.database.penduduk.index', ['quality' => 'duplicate'], 'resident.view', $summary('duplicates')),
                $this->kpi('Diperbarui 7 hari terakhir', 'history', '#10b981', 'staff.database.penduduk.index', ['updated_from' => now()->subDays(7)->toDateString()], 'resident.view', $summary('recent')),
            ],
            'quick' => [
                $this->quick('Tambah penduduk', 'user-plus', 'staff.database.penduduk.create', [], 'resident.create', true),
                $this->quick('Import CSV', 'upload', 'staff.database.import.form', [], 'resident.import'),
                $this->quick('Kualitas data', 'clipboard-check', 'staff.database.kualitas', [], 'resident.view'),
                $this->quick('Riwayat perubahan', 'history', 'staff.database.riwayat', [], 'resident.view'),
                $this->quick('Ekspor CSV', 'download', 'staff.database.penduduk.export', [], 'resident.export'),
            ],
        ];
    }

    private function pembangunan(): array
    {
        return [
            'key' => 'pembangunan', 'title' => 'Dashboard Pembangunan',
            'subtitle' => 'Program desa: status, tenggat, dan kendala.',
            'kpis' => [
                $this->kpi('Program berjalan', 'hammer', '#00a65a', 'staff.monitoring.pembangunan', [], ['monitoring.manage', 'reports.view'],
                    fn () => VillageProgram::where('status', 'ongoing')->count()),
                $this->kpi('Program terlambat', 'alarm-clock', '#e11d48', 'staff.monitoring.pembangunan', [], ['monitoring.manage', 'reports.view'],
                    fn () => VillageProgram::where(fn ($q) => $q->where('status', 'delayed')
                        ->orWhere(fn ($w) => $w->whereNotIn('status', ['completed'])->whereNotNull('end_date')->whereDate('end_date', '<', today())))->count()),
                $this->kpi('Direncanakan', 'clipboard-list', '#f59e0b', 'staff.monitoring.pembangunan', [], ['monitoring.manage', 'reports.view'],
                    fn () => VillageProgram::where('status', 'planned')->count()),
                $this->kpi('Selesai', 'check-circle-2', '#10b981', 'staff.monitoring.pembangunan', [], ['monitoring.manage', 'reports.view'],
                    fn () => VillageProgram::where('status', 'completed')->count()),
                $this->kpi('Dokumen desa', 'folder-open', '#6366f1', 'staff.knowledge.index', [], 'document.view',
                    fn () => Document::count()),
            ],
            'quick' => [
                $this->quick('Monitoring pembangunan', 'hard-hat', 'staff.monitoring.pembangunan', [], ['monitoring.manage', 'reports.view'], true),
                $this->quick('Monitoring anggaran', 'wallet', 'staff.monitoring.anggaran', [], ['monitoring.manage', 'reports.view']),
                $this->quick('Analitik data', 'bar-chart-3', 'staff.data-science.index', [], 'reports.view'),
                $this->quick('Unggah dokumen pendukung', 'upload', 'staff.knowledge.create', [], 'document.upload'),
            ],
        ];
    }

    private function keuangan(): array
    {
        $budget = fn (string $key) => fn () => app(StatisticsService::class)->budgetSummary()[$key] ?? 0;
        $rp = fn (Closure $value) => fn () => 'Rp '.number_format((float) $value(), 0, ',', '.');

        return [
            'key' => 'keuangan', 'title' => 'Dashboard Keuangan',
            'subtitle' => 'Anggaran dan realisasi (data demonstrasi, dihitung dari database).',
            'kpis' => [
                $this->kpi('Total anggaran belanja', 'wallet', '#1858ad', 'staff.monitoring.anggaran', [], ['monitoring.manage', 'reports.view'], $rp($budget('planned'))),
                $this->kpi('Realisasi anggaran', 'banknote', '#059669', 'staff.monitoring.anggaran', [], ['monitoring.manage', 'reports.view'], $rp($budget('realized'))),
                $this->kpi('Persentase realisasi', 'gauge', '#0ea5e9', 'staff.monitoring.anggaran', [], ['monitoring.manage', 'reports.view'], fn () => ($budget('percent'))().'%'),
                $this->kpi('Program berjalan', 'hammer', '#00a65a', 'staff.monitoring.pembangunan', [], ['monitoring.manage', 'reports.view'], fn () => VillageProgram::where('status', 'ongoing')->count()),
                $this->kpi('Dokumen desa', 'folder-open', '#6366f1', 'staff.knowledge.index', [], 'document.view', fn () => Document::count()),
            ],
            'quick' => [
                $this->quick('Monitoring anggaran', 'wallet', 'staff.monitoring.anggaran', [], ['monitoring.manage', 'reports.view'], true),
                $this->quick('Monitoring pembangunan', 'hard-hat', 'staff.monitoring.pembangunan', [], ['monitoring.manage', 'reports.view']),
                $this->quick('Dokumen keuangan', 'folder-open', 'staff.knowledge.index', [], 'document.view'),
                $this->quick('AI Desa', 'sparkles', 'staff.ai-desa.index', [], 'ai.use'),
            ],
        ];
    }

    private function berita(): array
    {
        $count = fn (string $status) => fn () => News::where('status', $status)->count();

        return [
            'key' => 'berita', 'title' => 'Dashboard Operator Berita',
            'subtitle' => 'Alur berita: draft, menunggu review, dan terbit.',
            'kpis' => [
                $this->kpi('Berita draft', 'file-pen', '#64748b', 'staff.berita.index', ['status' => 'draft'], ['news.create', 'news.edit'], $count('draft')),
                $this->kpi('Menunggu review', 'hourglass', '#f59e0b', 'staff.berita.index', ['status' => 'review'], ['news.create', 'news.edit'], $count('review')),
                $this->kpi('Berita terbit', 'newspaper', '#10b981', 'staff.berita.index', ['status' => 'published'], ['news.create', 'news.edit'], $count('published')),
                $this->kpi('Diarsipkan', 'archive', '#94a3b8', 'staff.berita.index', ['status' => 'archived'], ['news.create', 'news.edit'], $count('archived')),
            ],
            'quick' => [
                $this->quick('Buat berita', 'plus', 'staff.berita.create', [], 'news.create', true),
                $this->quick('Semua berita', 'list', 'staff.berita.index', [], ['news.create', 'news.edit']),
                $this->quick('Media library', 'image', 'staff.media.index', [], ['news.create', 'news.edit']),
                $this->quick('AI Desa', 'sparkles', 'staff.ai-desa.index', [], 'ai.use'),
            ],
        ];
    }

    private function sistem(): array
    {
        return [
            'key' => 'sistem', 'title' => 'Dashboard Admin Sistem',
            'subtitle' => 'Pengguna, aktivitas sistem, dan keamanan.',
            'kpis' => [
                $this->kpi('Akun staf', 'users', '#1d6fd6', 'staff.audit.index', [], 'audit.view',
                    fn () => User::whereIn('role', ['staff', 'kades'])->count()),
                $this->kpi('Aktivitas tercatat 24 jam', 'activity', '#10b981', 'staff.audit.index', [], 'audit.view',
                    fn () => AuditLog::where('created_at', '>=', now()->subDay())->count()),
                $this->kpi('Akses ditolak 24 jam', 'shield-alert', '#e11d48', 'staff.audit.index', ['action' => 'denied'], 'audit.view',
                    fn () => AuditLog::where('action', 'denied')->where('created_at', '>=', now()->subDay())->count()),
                $this->kpi('Peringatan dokumen aktif', 'file-warning', '#f97316', 'staff.knowledge.index', [], 'document.view',
                    fn () => DocumentAlert::active()->count()),
                $this->kpi('Penduduk (data demo)', 'database', '#7c5cff', 'staff.database.index', [], 'resident.view',
                    fn () => Resident::active()->count()),
            ],
            'quick' => [
                $this->quick('Audit log', 'scroll-text', 'staff.audit.index', [], 'audit.view', true),
                $this->quick('Analitik data', 'bar-chart-3', 'staff.data-science.index', [], 'reports.view'),
                $this->quick('Dokumen', 'folder-open', 'staff.knowledge.index', [], 'document.view'),
                $this->quick('AI Desa', 'sparkles', 'staff.ai-desa.index', [], 'ai.use'),
            ],
        ];
    }

    private function ppid(): array
    {
        return [
            'key' => 'ppid', 'title' => 'Dashboard PPID',
            'subtitle' => 'Dokumen publik, kelengkapan dokumen, dan pengaduan.',
            'kpis' => [
                $this->kpi('Dokumen terbit', 'folder-open', '#6366f1', 'staff.knowledge.index', [], 'document.view',
                    fn () => Document::where('status', 'published')->count()),
                $this->kpi('Peringatan dokumen aktif', 'file-warning', '#f97316', 'staff.knowledge.index', [], 'document.view',
                    fn () => DocumentAlert::active()->count()),
                $this->kpi('Pengaduan belum selesai', 'megaphone', '#7c5cff', 'staff.kantor.pengaduan.index', ['status' => 'unresolved'], 'complaint.manage',
                    fn () => Complaint::whereIn('status', ['open', 'in_progress'])->count()),
            ],
            'quick' => [
                $this->quick('Tambah dokumen', 'upload', 'staff.knowledge.create', [], 'document.upload', true),
                $this->quick('Dokumen desa', 'folder-open', 'staff.knowledge.index', [], 'document.view'),
                $this->quick('Pengaduan', 'megaphone', 'staff.kantor.pengaduan.index', ['status' => 'unresolved'], 'complaint.manage'),
            ],
        ];
    }

    private function umum(): array
    {
        return [
            'key' => 'umum', 'title' => 'Dashboard Staf', 'subtitle' => 'Ringkasan sesuai hak akses Anda.',
            'kpis' => [
                $this->kpi('Disposisi untuk saya', 'send', '#1d6fd6', 'staff.kantor.disposisi.index', [], null,
                    fn () => Disposition::where('to_user_id', auth()->id())->whereIn('status', ['pending', 'in_progress'])->count()),
                $this->kpi('Dokumen desa', 'folder-open', '#6366f1', 'staff.knowledge.index', [], 'document.view', fn () => Document::count()),
                $this->kpi('Pengajuan surat belum selesai', 'file-text', '#0fb4cf', 'staff.pelayanan.index', ['status' => 'open'], 'service.manage',
                    fn () => LetterRequest::whereIn('status', ServiceSla::OPEN)->count()),
                $this->kpi('Pengaduan belum selesai', 'megaphone', '#7c5cff', 'staff.kantor.pengaduan.index', ['status' => 'unresolved'], 'complaint.manage',
                    fn () => Complaint::whereIn('status', ['open', 'in_progress'])->count()),
            ],
            'quick' => [
                $this->quick('Kalender kegiatan', 'calendar-days', 'staff.kantor.kalender.index'),
                $this->quick('Dokumen desa', 'folder-open', 'staff.knowledge.index', [], 'document.view'),
            ],
        ];
    }

    // ---------------------------------------------------------------- util

    /** @param  string|array<int, string>|null  $perm  null = semua staf; array = salah satu izin. */
    private function kpi(string $label, string $icon, string $color, string $route, array $params, string|array|null $perm, Closure $value): array
    {
        return compact('label', 'icon', 'color', 'route', 'params', 'perm', 'value');
    }

    /** @param  string|array<int, string>|null  $perm */
    private function quick(string $label, string $icon, string $route, array $params = [], string|array|null $perm = null, bool $primary = false): array
    {
        return compact('label', 'icon', 'route', 'params', 'perm', 'primary');
    }

    /**
     * Saring berdasarkan izin lebih dulu, baru hitung nilainya, lalu ubah route menjadi URL.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function resolve(User $user, array $items, bool $withValue = true): array
    {
        $result = [];
        foreach ($items as $item) {
            if ($item['perm'] !== null && ! $user->hasAnyPermission((array) $item['perm'])) {
                continue;
            }

            $item['href'] = route($item['route'], $item['params']);
            if ($withValue) {
                $item['value'] = ($item['value'])();
            }
            unset($item['perm'], $item['route'], $item['params']);
            $result[] = $item;
        }

        return $result;
    }
}
