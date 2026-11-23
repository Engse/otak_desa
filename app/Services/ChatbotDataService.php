<?php

namespace App\Services;

use App\Models\ApbdesItem;
use App\Models\Family;
use App\Models\Resident;
use App\Models\User;
use App\Models\VillageOfficial;
use App\Models\VillageProfile;
use App\Support\QuestionFocus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * ChatbotDataService — Satu-satunya titik akses data terstruktur untuk chatbot.
 *
 * Prinsip:
 *  - Hanya operasi READ. Tidak ada INSERT/UPDATE/DELETE.
 *  - Semua query menggunakan parameter binding (bukan string interpolation).
 *  - Role check dilakukan di level service, BUKAN di level prompt AI.
 *  - Publik hanya mendapat data agregat yang sudah diizinkan untuk dipublikasikan.
 *  - Staff mendapat data sesuai permission yang terverifikasi dari sesi server.
 *  - Tidak ada data individu (NIK, nama, alamat, dll) yang bocor ke prompt AI.
 *
 * @method resolve(string $question, string $role, ?User $user) Deteksi intent dan ambil data.
 */
class ChatbotDataService
{
    // ── Intent keyword map ──────────────────────────────────────────────────

    /** Intent yang boleh diakses oleh semua role (publik, staff, kades). */
    private const PUBLIC_INTENTS = [
        'jumlah_penduduk'  => [
            'jumlah penduduk', 'berapa penduduk', 'jumlah jiwa', 'berapa jiwa',
            'berapa warga', 'jumlah warga', 'total penduduk', 'populasi desa',
            'total warga', 'penduduk desa', 'berapa orang', 'jumlah orang',
        ],
        'jumlah_kk'        => [
            'jumlah kk', 'jumlah kepala keluarga', 'berapa kk', 'berapa kepala keluarga',
            'jumlah keluarga', 'berapa keluarga', 'total kk', 'kepala keluarga',
            'berapa kk di desa', 'total keluarga',
        ],
        'jumlah_laki'      => [
            'jumlah laki', 'warga laki', 'penduduk laki', 'berapa laki',
            'laki-laki', 'pria', 'jumlah pria', 'warga pria',
        ],
        'jumlah_perempuan' => [
            'jumlah perempuan', 'warga perempuan', 'penduduk perempuan',
            'berapa perempuan', 'wanita', 'jumlah wanita', 'warga wanita',
        ],
        'jumlah_lansia'    => [
            'jumlah lansia', 'berapa lansia', 'warga lansia', 'penduduk lansia',
            'orang tua', 'manula', 'usia lanjut', 'usia tua', 'warga tua',
            'berapa manula', 'penduduk tua', 'jumlah orang tua',
        ],
        'jumlah_anak'      => [
            'jumlah anak', 'berapa anak', 'balita', 'anak-anak', 'anak kecil',
            'usia balita', 'jumlah balita', 'berapa balita', 'warga balita',
            'penduduk balita', 'anak usia dini',
        ],
        'jumlah_remaja'    => [
            'jumlah remaja', 'berapa remaja', 'pemuda', 'anak muda',
            'usia muda', 'remaja desa', 'berapa pemuda', 'warga muda',
        ],
        'jumlah_sekolah'   => [
            'masih sekolah', 'warga sekolah', 'pelajar', 'siswa',
            'mahasiswa', 'berapa pelajar', 'anak sekolah', 'berapa siswa',
            'jumlah pelajar', 'jumlah siswa',
        ],
        'kelompok_usia'    => [
            'kelompok usia', 'distribusi usia', 'breakdown usia', 'komposisi penduduk',
            'komposisi usia', 'persebaran usia', 'data usia', 'statistik usia',
            'berapa balita berapa lansia', 'jumlah per kelompok',
        ],
        'kelompok_rentan'  => [
            'kelompok rentan', 'warga rentan', 'kurang mampu', 'keluarga miskin',
            'tidak mampu', 'pra sejahtera', 'warga miskin', 'berapa rentan',
            'penduduk rentan', 'warga kurang mampu', 'keluarga kurang mampu',
            'berapa keluarga miskin', 'keluarga tidak mampu', 'rtlh',
            'rumah tidak layak', 'warga prasejahtera',
        ],
        'anggaran_total'   => [
            'anggaran desa', 'total anggaran', 'anggaran apbdes', 'apbdes',
            'anggaran tahun ini', 'berapa anggaran', 'dana desa', 'total belanja',
            'total dana', 'anggaran berapa', 'apbd desa', 'keuangan desa',
        ],
        'realisasi_anggaran' => [
            'realisasi anggaran', 'serapan anggaran', 'sudah terpakai',
            'sudah dipakai', 'berapa terpakai', 'berapa terealisasi',
            'penggunaan anggaran', 'anggaran terpakai',
        ],
        'perangkat_desa'   => [
            'siapa kepala desa', 'nama kepala desa', 'kades siapa', 'siapa kades',
            'kepala desa sekarang', 'siapa sekretaris', 'perangkat desa',
            'staf desa', 'pamong desa', 'siapa kaur', 'struktur desa',
            'pejabat desa', 'aparatur desa', 'pengurus desa',
        ],
    ];

    /** Intent yang boleh diakses oleh staff/kades dengan permission tertentu. */
    private const STAFF_INTENTS = [
        'anggaran_kategori' => [
            'anggaran kesehatan', 'dana kesehatan', 'anggaran pendidikan',
            'dana pendidikan', 'anggaran jalan', 'dana jalan',
            'anggaran infrastruktur', 'anggaran pemberdayaan', 'dana sosial', 'anggaran bidang',
        ],
    ];

    // ── Usia definisi ───────────────────────────────────────────────────────
    private const USIA_LANSIA_MIN   = 60;
    private const USIA_REMAJA_MIN   = 15;
    private const USIA_REMAJA_MAX   = 24;
    private const USIA_BALITA_MAX   = 5;   // BPS: balita 0-5 th
    private const USIA_SEKOLAH_MIN  = 6;
    private const USIA_SEKOLAH_MAX  = 17;  // sekolah 6-17 th (SD-SMA)

    // ──────────────────────────────────────────────────────────────────────

    /**
     * Resolve pertanyaan ke data DB terstruktur.
     * Kembalikan null jika pertanyaan tidak terdeteksi sebagai query data.
     *
     * @param  string    $role  'public' | 'staff' | 'kades' — HARUS dari sesi server.
     * @param  ?User     $user  User yang terautentikasi (null = publik).
     * @return array{reply:string, sources:array<int,array<string,mixed>>, found:bool, data_source:string}|null
     */
    public function resolve(string $question, string $role, ?User $user = null): ?array
    {
        $q = mb_strtolower(trim($question));

        // Deteksi intent
        $intent = $this->detectIntent($q, $role, $user);

        if ($intent === null) {
            return null;
        }

        return match ($intent) {
            'jumlah_penduduk'     => $this->replyJumlahPenduduk(),
            'jumlah_kk'           => $this->replyJumlahKk(),
            'jumlah_laki'         => $this->replyJumlahGender('L'),
            'jumlah_perempuan'    => $this->replyJumlahGender('P'),
            'jumlah_lansia'       => $this->replyJumlahLansia(),
            'jumlah_anak'         => $this->replyJumlahAnak(),
            'jumlah_remaja'       => $this->replyJumlahRemaja(),
            'jumlah_sekolah'      => $this->replyJumlahSekolah(),
            'kelompok_usia'       => $this->replyKelompokUsia(),
            'kelompok_rentan'     => $this->replyKelompokRentan(),
            'anggaran_total'      => $this->replyAnggaranTotal(),
            'realisasi_anggaran'  => $this->replyRealisasiAnggaran(),
            'anggaran_kategori'   => $this->replyAnggaranKategori($q),
            'perangkat_desa'      => $this->replyPerangkatDesa(),
            default               => null,
        };
    }

    // ── Intent Detection ───────────────────────────────────────────────────

    /**
     * Deteksi intent dari pertanyaan. Role check dilakukan di sini.
     * Staff intent hanya dikembalikan jika user memiliki permission yang sesuai.
     */
    private function detectIntent(string $q, string $role, ?User $user): ?string
    {
        // Cek public intents dulu (semua role bisa)
        foreach (self::PUBLIC_INTENTS as $intent => $keywords) {
            if ($this->matches($q, $keywords)) {
                return $intent;
            }
        }

        // Cek staff intents (hanya staff/kades dengan permission)
        if ($role !== 'public') {
            foreach (self::STAFF_INTENTS as $intent => $keywords) {
                // Tambahan permission check per intent
                if ($intent === 'anggaran_kategori' && $user && ! $user->hasAnyPermission(['monitoring.manage', 'reports.view'])) {
                    continue;
                }
                if ($intent === 'jumlah_miskin' && $user && ! $user->hasAnyPermission(['resident.view', 'reports.view'])) {
                    continue;
                }

                if ($this->matches($q, $keywords)) {
                    return $intent;
                }
            }
        }

        return null;
    }

    /**
     * Sebuah intent hanya dipakai bila (1) ada kata kuncinya DAN (2) seluruh kata inti pertanyaan
     * memang bagian dari intent itu. Tanpa syarat kedua, "berapa anggaran pembangunan jalan?"
     * dijawab dengan total APBDes dan "catatan evaluasi kinerja perangkat desa" dijawab dengan
     * daftar perangkat desa. Pertanyaan spesifik seperti itu diteruskan ke RAG/dokumen.
     *
     * @param  array<int, string>  $keywords
     */
    private function matches(string $q, array $keywords): bool
    {
        foreach ($keywords as $kw) {
            if (str_contains($q, $kw)) {
                return QuestionFocus::isFocused($q, $keywords, 0);
            }
        }

        return false;
    }

    // ── Data Resolvers — Publik ────────────────────────────────────────────

    private function replyJumlahPenduduk(): array
    {
        $data = $this->overviewCached();
        $total    = number_format((int) $data['population'], 0, ',', '.');
        $laki     = number_format((int) $data['male'], 0, ',', '.');
        $perempuan= number_format((int) $data['female'], 0, ',', '.');

        return $this->makeReply(
            "Jumlah penduduk Desa Penambangan saat ini sebanyak **{$total} jiwa** ({$laki} laki-laki, {$perempuan} perempuan).",
            'database_penduduk'
        );
    }

    private function replyJumlahKk(): array
    {
        $data = $this->overviewCached();
        $jumlah = number_format((int) $data['families'], 0, ',', '.');

        return $this->makeReply(
            "Jumlah kepala keluarga (KK) di Desa Penambangan saat ini sebanyak **{$jumlah} KK**.",
            'database_keluarga'
        );
    }

    private function replyJumlahGender(string $gender): array
    {
        $data  = $this->overviewCached();
        $field = $gender === 'L' ? 'male' : 'female';
        $label = $gender === 'L' ? 'laki-laki' : 'perempuan';
        $jumlah = number_format((int) $data[$field], 0, ',', '.');

        return $this->makeReply(
            "Jumlah penduduk **{$label}** di Desa Penambangan sebanyak **{$jumlah} jiwa**.",
            'database_penduduk'
        );
    }

    private function replyJumlahLansia(): array
    {
        $min  = self::USIA_LANSIA_MIN;
        $cutoff = now()->subYears($min)->toDateString();

        $jumlah = Cache::remember('chatbot.lansia.count', 300, fn () =>
            Resident::active()
                ->whereNotNull('birth_date')
                ->whereDate('birth_date', '<=', $cutoff)
                ->count()
        );

        if ($jumlah === 0) {
            return $this->makeReply(
                "Data jumlah lansia (usia ≥ {$min} tahun) belum tersedia di sistem.",
                'database_penduduk'
            );
        }

        $formatted = number_format($jumlah, 0, ',', '.');

        return $this->makeReply(
            "Jumlah penduduk lansia (usia ≥ {$min} tahun) di Desa Penambangan sebanyak **{$formatted} jiwa**.",
            'database_penduduk'
        );
    }

    private function replyJumlahAnak(): array
    {
        $max   = self::USIA_BALITA_MAX;
        $cutoff = now()->subYears($max + 1)->addDay()->toDateString();

        $jumlah = Cache::remember('chatbot.balita.count', 300, fn () =>
            Resident::active()
                ->whereNotNull('birth_date')
                ->whereDate('birth_date', '>=', $cutoff)
                ->count()
        );

        if ($jumlah === 0) {
            return $this->makeReply(
                "Data jumlah anak balita (usia 0–{$max} tahun) belum tersedia di sistem.",
                'database_penduduk'
            );
        }

        $formatted = number_format($jumlah, 0, ',', '.');

        return $this->makeReply(
            "Jumlah penduduk anak/balita (usia 0–{$max} tahun) di Desa Penambangan sebanyak **{$formatted} jiwa**.",
            'database_penduduk'
        );
    }

    private function replyJumlahRemaja(): array
    {
        $min   = self::USIA_REMAJA_MIN;
        $max   = self::USIA_REMAJA_MAX;
        $from  = now()->subYears($max + 1)->addDay()->toDateString();
        $to    = now()->subYears($min)->toDateString();

        $jumlah = Cache::remember('chatbot.remaja.count', 300, fn () =>
            Resident::active()
                ->whereNotNull('birth_date')
                ->whereDate('birth_date', '>=', $from)
                ->whereDate('birth_date', '<=', $to)
                ->count()
        );

        if ($jumlah === 0) {
            return $this->makeReply(
                "Data jumlah remaja/pemuda (usia {$min}–{$max} tahun) belum tersedia di sistem.",
                'database_penduduk'
            );
        }

        $formatted = number_format($jumlah, 0, ',', '.');

        return $this->makeReply(
            "Jumlah penduduk remaja/pemuda (usia {$min}–{$max} tahun) di Desa Penambangan sebanyak **{$formatted} jiwa**.",
            'database_penduduk'
        );
    }

    private function replyJumlahSekolah(): array
    {
        $min  = self::USIA_SEKOLAH_MIN;
        $max  = self::USIA_SEKOLAH_MAX;
        $from = now()->subYears($max + 1)->addDay()->toDateString();
        $to   = now()->subYears($min)->toDateString();

        $jumlahUsia = Cache::remember('chatbot.sekolah.count', 300, fn () =>
            Resident::active()
                ->whereNotNull('birth_date')
                ->whereDate('birth_date', '>=', $from)
                ->whereDate('birth_date', '<=', $to)
                ->count()
        );

        if ($jumlahUsia === 0) {
            return $this->makeReply(
                "Data jumlah warga usia sekolah (usia {$min}–{$max} tahun) belum tersedia di sistem.",
                'database_penduduk'
            );
        }

        $formatted = number_format($jumlahUsia, 0, ',', '.');

        return $this->makeReply(
            "Jumlah penduduk usia sekolah (usia {$min}–{$max} tahun) di Desa Penambangan sebanyak **{$formatted} jiwa**.",
            'database_penduduk'
        );
    }

    /**
     * Ringkasan distribusi kelompok usia (balita, usia sekolah, remaja, dewasa, lansia).
     * Menggunakan ResidentClassificationService agar definisi konsisten.
     */
    private function replyKelompokUsia(): array
    {
        $data = Cache::remember('chatbot.kelompok_usia.v1', 300, fn () =>
            app(ResidentClassificationService::class)->ageSummary()
        );

        $groups = $data['groups'] ?? [];
        $total  = (int) ($data['total'] ?? 0);

        if ($total === 0) {
            return $this->makeReply(
                'Data distribusi usia penduduk belum tersedia di sistem.',
                'database_penduduk'
            );
        }

        $label = [
            'balita'       => 'Balita (0–5 th)',
            'usia_sekolah' => 'Usia Sekolah (6–17 th)',
            'remaja'       => 'Remaja (18–24 th)',
            'dewasa'       => 'Dewasa (25–59 th)',
            'lansia'       => 'Lansia (≥60 th)',
        ];

        $lines = '';
        foreach ($label as $key => $desc) {
            $n    = (int) ($groups[$key] ?? 0);
            $pct  = $total > 0 ? round($n / $total * 100, 1) : 0;
            $lines .= "• {$desc}: **" . number_format($n, 0, ',', '.') . "** jiwa ({$pct}%)\n";
        }

        $totalFmt = number_format($total, 0, ',', '.');

        return $this->makeReply(
            "**Komposisi Penduduk Desa Penambangan** (total {$totalFmt} jiwa):\n\n{$lines}",
            'database_penduduk'
        );
    }

    /**
     * Kelompok rentan: lansia + warga usia produktif yang tidak bekerja & pendidikan rendah.
     * Ini bukan "keluarga miskin" resmi — melainkan indikator kerentanan berbasis data desa.
     */
    private function replyKelompokRentan(): array
    {
        $data = Cache::remember('chatbot.kelompok_rentan.v1', 300, fn () =>
            app(ResidentClassificationService::class)->vulnerableSummary()
        );

        $lansia      = (int) ($data['lansia'] ?? 0);
        $rentan      = (int) ($data['rentan'] ?? 0);
        $totalRentan = (int) ($data['total_rentan'] ?? 0);
        $total       = (int) ($data['total'] ?? 0);
        $pctLansia   = (float) ($data['pct_lansia'] ?? 0);
        $pctRentan   = (float) ($data['pct_rentan'] ?? 0);

        if ($total === 0) {
            return $this->makeReply(
                'Data kelompok rentan penduduk belum tersedia di sistem.',
                'database_penduduk'
            );
        }

        $fLansia      = number_format($lansia, 0, ',', '.');
        $fRentan      = number_format($rentan, 0, ',', '.');
        $fTotalRentan = number_format($totalRentan, 0, ',', '.');

        return $this->makeReply(
            "**Kelompok Rentan Desa Penambangan:**\n\n"
            ."• Lansia (≥60 th): **{$fLansia} jiwa** ({$pctLansia}% dari total)\n"
            ."• Warga rentan lainnya (usia produktif, tidak bekerja & pend. rendah): **{$fRentan} jiwa**\n"
            ."• **Total kelompok rentan: {$fTotalRentan} jiwa** ({$pctRentan}% dari total penduduk)\n\n"
            ."*Catatan: \"rentan\" berdasarkan indikator pekerjaan & pendidikan, bukan status bansos resmi.*",
            'database_penduduk'
        );
    }

    private function replyAnggaranTotal(): ?array
    {
        $year    = (int) (ApbdesItem::max('year') ?: now()->year);
        $planned = (float) ApbdesItem::where('year', $year)->where('component', 'belanja')->sum('budget');
        $realized= (float) ApbdesItem::where('year', $year)->where('component', 'belanja')->sum('realized');

        if ($planned <= 0) {
            return null; // tidak ada data terstruktur: biarkan RAG (dokumen APBDes) yang menjawab
        }

        $pct     = $planned > 0 ? round($realized / $planned * 100, 1) : 0;
        $fPlanned = 'Rp ' . number_format($planned, 0, ',', '.');
        $fRealized = 'Rp ' . number_format($realized, 0, ',', '.');

        return $this->makeReply(
            "Anggaran belanja Desa Penambangan tahun **{$year}** sebesar **{$fPlanned}**, dengan realisasi **{$fRealized}** ({$pct}%).",
            'database_apbdes'
        );
    }

    private function replyRealisasiAnggaran(): ?array
    {
        $year     = (int) (ApbdesItem::max('year') ?: now()->year);
        $planned  = (float) ApbdesItem::where('year', $year)->where('component', 'belanja')->sum('budget');
        $realized = (float) ApbdesItem::where('year', $year)->where('component', 'belanja')->sum('realized');

        if ($planned <= 0) {
            return null;
        }

        $pct       = $planned > 0 ? round($realized / $planned * 100, 1) : 0;
        $fRealized = 'Rp ' . number_format($realized, 0, ',', '.');
        $fPlanned  = 'Rp ' . number_format($planned, 0, ',', '.');
        $sisa      = 'Rp ' . number_format(max(0, $planned - $realized), 0, ',', '.');

        return $this->makeReply(
            "Realisasi anggaran belanja tahun **{$year}** sebesar **{$fRealized}** dari pagu **{$fPlanned}** ({$pct}%). Sisa anggaran {$sisa}.",
            'database_apbdes'
        );
    }

    /**
     * Anggaran per kategori/bidang — hanya untuk staff dengan permission monitoring.
     */
    private function replyAnggaranKategori(string $q): ?array
    {
        $year = (int) (ApbdesItem::max('year') ?: now()->year);

        // Deteksi bidang yang ditanyakan
        $bidangMap = [
            'kesehatan'      => ['kesehatan', 'posyandu', 'puskesmas', 'kesehatan masyarakat'],
            'pendidikan'     => ['pendidikan', 'sekolah', 'paud', 'belajar'],
            'jalan'          => ['jalan', 'infrastruktur jalan', 'perbaikan jalan'],
            'infrastruktur'  => ['infrastruktur', 'pembangunan', 'fisik'],
            'pemberdayaan'   => ['pemberdayaan', 'umkm', 'pelatihan'],
            'sosial'         => ['sosial', 'bantuan', 'blt', 'pkh'],
        ];

        $matchedBidang = null;
        foreach ($bidangMap as $bidang => $keywords) {
            foreach ($keywords as $kw) {
                if (str_contains($q, $kw)) {
                    $matchedBidang = $bidang;
                    break 2;
                }
            }
        }

        if ($matchedBidang === null) {
            return $this->replyAnggaranTotal();
        }

        // Query dengan LIKE yang aman (parameter binding)
        $items = ApbdesItem::where('year', $year)
            ->where('component', 'belanja')
            ->where(function ($query) use ($matchedBidang) {
                $query->whereRaw('LOWER(category) LIKE ?', ['%' . $matchedBidang . '%'])
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%' . $matchedBidang . '%']);
            })
            ->selectRaw('SUM(budget) as total_budget, SUM(realized) as total_realized, COUNT(*) as item_count')
            ->first();

        $totalBudget   = (float) ($items?->total_budget ?? 0);
        $totalRealized = (float) ($items?->total_realized ?? 0);

        if ($totalBudget <= 0) {
            return null;
        }

        $pct        = $totalBudget > 0 ? round($totalRealized / $totalBudget * 100, 1) : 0;
        $fBudget    = 'Rp ' . number_format($totalBudget, 0, ',', '.');
        $fRealized  = 'Rp ' . number_format($totalRealized, 0, ',', '.');

        return $this->makeReply(
            "Anggaran bidang **{$matchedBidang}** tahun {$year} sebesar **{$fBudget}**, realisasi **{$fRealized}** ({$pct}%).",
            'database_apbdes'
        );
    }

    private function replyPerangkatDesa(): array
    {
        $officials = VillageOfficial::where('is_active', true)
            ->orderBy('order_number')
            ->get(['name', 'position']);

        if ($officials->isEmpty()) {
            $profile = VillageProfile::current();
            $name    = $profile?->village_name ?? 'Desa Penambangan';

            return $this->makeReply(
                "Data perangkat {$name} belum tersedia di sistem. Silakan kunjungi kantor desa.",
                'database_perangkat'
            );
        }

        // Kepala desa khusus
        $kades = $officials->first(fn ($o) =>
            str_contains(mb_strtolower((string) $o->position), 'kepala')
        );

        $lines = $officials->map(fn ($o) => "• **{$o->name}** — {$o->position}")->implode("\n");

        $reply = "**Perangkat Desa Penambangan:**\n\n{$lines}";
        if ($kades) {
            $reply = "Kepala Desa Penambangan saat ini adalah **{$kades->name}** ({$kades->position}).\n\n{$reply}";
        }

        return $this->makeReply($reply, 'database_perangkat');
    }

    // ── Helpers ────────────────────────────────────────────────────────────

    /**
     * @return array<string, int>
     */
    private function overviewCached(): array
    {
        return Cache::remember('chatbot.overview.v1', 300, fn () => [
            'population' => Resident::active()->count(),
            'male'       => Resident::active()->where('gender', 'L')->count(),
            'female'     => Resident::active()->where('gender', 'P')->count(),
            'families'   => Family::count(),
        ]);
    }

    /**
     * @return array{reply:string, sources:array<int,array<string,mixed>>, found:bool, data_source:string}
     */
    private function makeReply(string $reply, string $dataSource): array
    {
        return [
            'reply'       => $reply,
            'sources'     => [['title' => 'Data Resmi Desa Penambangan', 'url' => route('public.statistik')]],
            'found'       => true,
            'data_source' => $dataSource,
            'confidence'  => null,
        ];
    }
}
