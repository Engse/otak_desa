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
use App\Models\User;
use App\Models\VillageOfficial;
use App\Models\VillageProfile;
use App\Models\VillageProgram;
use App\Support\Text;

/**
 * Service untuk mengambil data aktual dari database secara read-only dan aman.
 * Data yang diambil disesuaikan dengan role dan permissions pengguna:
 * - Public: Profil desa, statistik agregat penduduk, layanan surat, program publik, berita.
 * - Staff/Kades: Data internal sesuai izin (anggaran, pengaduan, surat masuk/keluar, data kependudukan).
 */
class DatabaseQueryService
{
    public function __construct(
        private StatisticsService $stats,
    ) {
    }

    /**
     * Cari data aktual yang relevan dengan pertanyaan user.
     * Mengembalikan string ringkasan data terstruktur untuk di-inject ke prompt LLM.
     *
     * @param  string  $question  Pertanyaan pengguna
     * @param  string  $role      'public' | 'staff' | 'kades'
     * @param  User|null  $user   Objek user jika terotentikasi
     * @return array{text:string,topics:array<int,string>}  Data terstruktur dan topik yang cocok
     */
    public function queryRelevantData(string $question, string $role, ?User $user = null): array
    {
        $q = mb_strtolower(trim($question));
        $topics = [];
        $facts = [];

        try {
            // 1. Data Profil Desa (Kepala desa, visi misi, kontak, alamat)
            if ($this->matchesPhrase($q, ['profil desa', 'kepala desa', 'nama kades', 'siapa kades', 'alamat kantor', 'jam buka', 'jam pelayanan', 'visi desa', 'misi desa', 'visi dan misi', 'kontak kantor', 'nomor kantor', 'email kantor', 'jumlah dusun'])) {
                $profileFacts = $this->getProfileFacts($q);
                if ($profileFacts) {
                    $facts[] = $profileFacts;
                    $topics[] = 'profil_desa';
                }
            }

            // 2. Statistik Kependudukan Agregat (Jumlah penduduk, laki-laki/perempuan, KK, sebaran)
            if ($this->matchesPhrase($q, ['jumlah penduduk', 'total penduduk', 'berapa penduduk', 'populasi', 'jumlah jiwa', 'kepala keluarga', 'jumlah kk', 'berapa kk', 'demografi', 'rekap penduduk'])) {
                $popFacts = $this->getPopulationFacts($q, $role, $user);
                if ($popFacts) {
                    $facts[] = $popFacts;
                    $topics[] = 'kependudukan';
                }
            }

            // 3. Program Pembangunan Desa (daftar umum program pembangunan)
            if ($this->matchesPhrase($q, ['daftar program', 'program pembangunan desa', 'apa saja program', 'kegiatan pembangunan desa', 'progres fisik pembangunan', 'progres pembangunan', 'proyek pembangunan'])) {
                $progFacts = $this->getProgramFacts($role, $user);
                if ($progFacts) {
                    $facts[] = $progFacts;
                    $topics[] = 'pembangunan';
                }
            }

            // 4. Layanan Surat (daftar layanan yang tersedia)
            if ($this->matchesPhrase($q, ['daftar layanan', 'layanan surat', 'jenis surat apa saja', 'surat apa saja yang bisa'])) {
                $letterFacts = $this->getLetterFacts($q, $role, $user);
                if ($letterFacts) {
                    $facts[] = $letterFacts;
                    $topics[] = 'pelayanan_surat';
                }
            }

            // 5. APBDes & Keuangan Desa
            if ($this->matchesPhrase($q, ['apbdes', 'realisasi apbdes', 'anggaran pendapatan dan belanja', 'dana desa tahun', 'total anggaran desa', 'realisasi belanja desa', 'anggaran desa'])) {
                $budgetFacts = $this->getBudgetFacts($role, $user);
                if ($budgetFacts) {
                    $facts[] = $budgetFacts;
                    $topics[] = 'anggaran';
                }
            }

            // 6. Pengaduan Masyarakat
            if ($this->matchesPhrase($q, ['rekap pengaduan', 'statistik pengaduan', 'daftar pengaduan', 'berapa pengaduan', 'pengaduan yang belum', 'pengaduan'])) {
                $complaintFacts = $this->getComplaintFacts($role, $user);
                if ($complaintFacts) {
                    $facts[] = $complaintFacts;
                    $topics[] = 'pengaduan';
                }
            }

            // 7. Berita dan Pengumuman Terbaru
            if ($this->matchesPhrase($q, ['berita terbaru', 'kabar desa terbaru', 'pengumuman terbaru', 'agenda desa'])) {
                $newsFacts = $this->getNewsFacts();
                if ($newsFacts) {
                    $facts[] = $newsFacts;
                    $topics[] = 'berita';
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::channel('ai')->warning('database_query_error', ['error' => $e->getMessage()]);
        }

        return [
            'text' => implode("\n\n", $facts),
            'topics' => $topics,
        ];
    }

    /**
     * Data profil desa (alamat, kepala desa, kontak, visi misi).
     */
    private function getProfileFacts(string $query): string
    {
        $profile = VillageProfile::current();
        $officials = VillageOfficial::active()->get();
        $kades = $officials->first(fn ($o) => str_contains(mb_strtolower($o->position ?? ''), 'kepala desa')) ?? $officials->first();

        $lines = ["- Nama Desa: {$profile->village_name}, {$profile->district_name}, {$profile->regency_name}, {$profile->province_name}."];

        if ($kades) {
            $lines[] = "- Kepala Desa: {$kades->name}".($kades->period ? " (Periode: {$kades->period})" : '').'.';
        }

        if ($profile->office_address) {
            $lines[] = "- Alamat Kantor Desa: {$profile->office_address}.";
        }
        if ($profile->service_hours) {
            $lines[] = "- Jam Layanan Kantor: {$profile->service_hours}.";
        }
        if ($profile->office_phone) {
            $lines[] = "- Telepon Kantor: {$profile->office_phone}.";
        }
        if ($profile->office_email) {
            $lines[] = "- Email Resmi: {$profile->office_email}.";
        }
        if ($profile->dusun_count) {
            $lines[] = "- Jumlah Dusun: {$profile->dusun_count} dusun.";
        }

        if (str_contains($query, 'visi') || str_contains($query, 'misi')) {
            if ($profile->vision) {
                $lines[] = "- Visi Desa: {$profile->vision}";
            }
            if (! empty($profile->missions)) {
                $lines[] = "- Misi Desa: ".implode('; ', (array) $profile->missions);
            }
        }

        return "DATA PROFIL DESA:\n".implode("\n", $lines);
    }

    /**
     * Data kependudukan agregat (tidak pernah mengekspos NIK / identitas individu ke publik).
     */
    private function getPopulationFacts(string $query, string $role, ?User $user): string
    {
        $overview = $this->stats->overview();

        $lines = [
            "- Total Penduduk Aktif: ".number_format($overview['population'], 0, ',', '.')." jiwa.",
            "- Laki-laki: ".number_format($overview['male'], 0, ',', '.')." orang.",
            "- Perempuan: ".number_format($overview['female'], 0, ',', '.')." orang.",
            "- Jumlah Kepala Keluarga (KK): ".number_format($overview['families'], 0, ',', '.')." KK.",
            "- Wilayah: {$overview['dusun']} Dusun, {$overview['rw']} RW, {$overview['rt']} RT.",
        ];

        // Jika staff/kades dengan izin resident.view, tambahkan rincian per dusun
        $canViewDetail = $role === 'kades' || ($user && $user->hasPermission('resident.view'));
        if ($canViewDetail && (str_contains($query, 'dusun') || str_contains($query, 'wilayah') || str_contains($query, 'rekap'))) {
            $byDusun = Resident::active()
                ->whereNotNull('dusun')
                ->selectRaw('dusun, count(*) as total')
                ->groupBy('dusun')
                ->pluck('total', 'dusun');

            if ($byDusun->isNotEmpty()) {
                $dusunDetails = $byDusun->map(fn ($cnt, $d) => "{$d}: {$cnt} jiwa")->implode(', ');
                $lines[] = "- Sebaran per Dusun: {$dusunDetails}.";
            }
        }

        return "DATA KEPENDUDUKAN (AGREGAT RESMI):\n".implode("\n", $lines);
    }

    /**
     * Data program pembangunan desa.
     */
    private function getProgramFacts(string $role, ?User $user): string
    {
        $programs = VillageProgram::with('developmentProgresses')->take(6)->get();

        if ($programs->isEmpty()) {
            return "DATA PROGRAM PEMBANGUNAN: Belum ada data program pembangunan aktif tercatat.";
        }

        $canViewBudget = $role === 'kades' || ($user && $user->hasAnyPermission(['monitoring.manage', 'reports.view']));

        $lines = [];
        foreach ($programs as $prog) {
            $progress = (int) ($prog->developmentProgresses->first()?->percentage ?? 0);
            $info = "- Program: {$prog->name} | Status: {$prog->status} | Progres Fisik: {$progress}%";

            if ($canViewBudget && $prog->budget_planned > 0) {
                $info .= " | Anggaran Rencana: Rp ".number_format($prog->budget_planned, 0, ',', '.');
            }

            if ($prog->location) {
                $info .= " | Lokasi: {$prog->location}";
            }

            $lines[] = $info;
        }

        return "DATA PROGRAM PEMBANGUNAN:\n".implode("\n", $lines);
    }

    /**
     * Data pelayanan surat.
     */
    private function getLetterFacts(string $query, string $role, ?User $user): string
    {
        $types = LetterType::where('is_active', true)->pluck('name')->all();
        $lines = ["- Daftar Jenis Layanan Surat Tersedia: ".implode(', ', $types).'.'];

        // Jika staff/kades dengan izin service.manage, berikan rekap permohonan
        $canViewQueue = $role === 'kades' || ($user && $user->hasPermission('service.manage'));
        if ($canViewQueue) {
            $total = LetterRequest::count();
            $pending = LetterRequest::whereIn('status', ['submitted', 'verified', 'processing'])->count();
            $completed = LetterRequest::where('status', 'completed')->count();

            $lines[] = "- Total Permohonan Surat Masuk: {$total}.";
            $lines[] = "- Permohonan Sedang Diproses/Antre: {$pending}.";
            $lines[] = "- Permohonan Selesai: {$completed}.";
        }

        return "DATA LAYANAN SURAT DESA:\n".implode("\n", $lines);
    }

    /**
     * Data APBDes / Keuangan desa.
     * Publik hanya melihat angka makro yang dipublikasikan.
     * Staff/Kades dengan izin monitoring.manage/reports.view dapat melihat rincian realisasi.
     */
    private function getBudgetFacts(string $role, ?User $user): string
    {
        $canViewInternal = $role === 'kades' || ($user && $user->hasAnyPermission(['monitoring.manage', 'reports.view']));

        $budget = $this->stats->budgetSummary();
        $year = $budget['year'];

        $lines = [
            "- Tahun Anggaran: {$year}.",
            "- Total Belanja Rencana: Rp ".number_format($budget['planned'], 0, ',', '.').".",
            "- Realisasi Belanja: Rp ".number_format($budget['realized'], 0, ',', '.')." ({$budget['percent']}%).",
            "- Pendapatan Rencana: Rp ".number_format($budget['income_budget'], 0, ',', '.').".",
            "- Realisasi Pendapatan: Rp ".number_format($budget['income_realized'], 0, ',', '.').".",
        ];

        if ($canViewInternal) {
            $pembiayaanBudget = $budget['financing_budget'] ?? 0;
            $pembiayaanRealized = $budget['financing_realized'] ?? 0;
            $lines[] = "- Pembiayaan Rencana: Rp ".number_format($pembiayaanBudget, 0, ',', '.').".";
            $lines[] = "- Realisasi Pembiayaan: Rp ".number_format($pembiayaanRealized, 0, ',', '.').".";
        }

        return "DATA ANGGARAN PENDAPATAN & BELANJA DESA (APBDES {$year}):\n".implode("\n", $lines);
    }

    /**
     * Data pengaduan masyarakat.
     * Publik hanya melihat statistik umum (jumlah pengaduan terselesaikan).
     * Staff/Kades dengan izin complaint.manage melihat status antrean dan tindak lanjut.
     */
    private function getComplaintFacts(string $role, ?User $user): string
    {
        $canManage = $role === 'kades' || ($user && $user->hasPermission('complaint.manage'));

        $total = Complaint::count();
        $resolved = Complaint::whereIn('status', ['resolved', 'closed'])->count();
        $open = Complaint::whereIn('status', ['open', 'in_progress'])->count();

        $lines = [
            "- Total Pengaduan Tercatat: {$total}.",
            "- Pengaduan Berhasil Diselesaikan: {$resolved}.",
        ];

        if ($canManage) {
            $lines[] = "- Pengaduan Masih Terbuka / Perlu Ditangani: {$open}.";
            $urgent = Complaint::where('status', 'open')->latest('submitted_at')->take(3)->pluck('subject')->all();
            if ($urgent) {
                $lines[] = "- Subjek Pengaduan Terbuka Terbaru: ".implode('; ', $urgent).".";
            }
        }

        return "DATA PENGADUAN MASYARAKAT:\n".implode("\n", $lines);
    }

    /**
     * Berita dan informasi publik terbaru.
     */
    private function getNewsFacts(): string
    {
        $news = News::published()->latest('published_at')->take(3)->get(['title', 'published_at']);

        if ($news->isEmpty()) {
            return '';
        }

        $lines = [];
        foreach ($news as $item) {
            $date = $item->published_at ? $item->published_at->format('d/m/Y') : '-';
            $lines[] = "- {$item->title} ({$date})";
        }

        return "BERITA / PENGUMUMAN TERBARU DESA:\n".implode("\n", $lines);
    }

    private function matchesPhrase(string $haystack, array $phrases): bool
    {
        foreach ($phrases as $phrase) {
            $pattern = '/\b'.preg_quote(mb_strtolower($phrase), '/').'\b/u';
            if (preg_match($pattern, $haystack)) {
                return true;
            }
        }

        return false;
    }

    private function matchesAny(string $haystack, array $keywords): bool
    {
        return $this->matchesPhrase($haystack, $keywords);
    }
}
