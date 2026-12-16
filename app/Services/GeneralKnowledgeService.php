<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\LetterType;
use App\Models\News;
use App\Models\VillageEvent;
use App\Models\VillageOfficial;
use App\Models\VillageProfile;
use App\Models\VillageProgram;
use App\Services\Ai\DomainGuardrail;
use App\Services\StatisticsService;
use App\Support\QuestionFocus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * GeneralKnowledgeService — menjawab pertanyaan umum tentang Desa Penambangan
 * dari data aktual database.
 *
 * DIPAKAI sebagai FALLBACK ketika RAG tidak menemukan dokumen yang relevan.
 * Semua jawaban bersumber dari data riil (database), bukan pengetahuan model.
 *
 * Alur di PublicPortalController:
 *   1. ServiceAssistant (layanan/surat)
 *   2. RagService (dokumen)
 *   3. GeneralKnowledgeService (pengetahuan umum desa dari DB)
 *   4. Pesan "tidak ditemukan" (hanya jika tidak ada yang cocok sama sekali)
 */
class GeneralKnowledgeService
{
    /**
     * Kumpulan topik yang dipahami oleh service ini beserta kata kunci pendeteksinya.
     * Urutan penting — yang lebih spesifik di atas.
     */
    private const TOPICS = [
        // Profil & Identitas Desa
        'profil_desa'     => ['profil', 'tentang desa', 'desa penambangan', 'lokasi desa', 'alamat desa', 'dimana desa', 'letak desa', 'identitas desa', 'nama desa'],
        'visi_misi'       => ['visi', 'misi', 'tujuan desa', 'visi misi', 'cita-cita desa'],
        'sejarah'         => ['sejarah', 'asal usul', 'berdiri', 'didirikan', 'asal-usul', 'history'],
        'perangkat'       => ['perangkat', 'pamong', 'kepala desa', 'kades', 'sekretaris', 'kaur', 'kasi', 'kadus', 'struktur organisasi', 'pejabat', 'aparatur', 'staf desa'],
        'kontak'          => ['kontak', 'nomor telepon', 'telepon', 'email', 'alamat kantor', 'jam pelayanan', 'jam buka', 'jam kantor', 'hubungi', 'kantor desa'],

        // Layanan Publik
        'layanan_umum'    => ['layanan', 'pelayanan', 'cara mengurus', 'prosedur', 'mekanisme', 'alur', 'cara membuat'],
        'cara_laporan'    => ['cara laporan', 'cara membuat laporan', 'bagaimana laporan', 'buat laporan', 'laporan ke desa', 'laporan masyarakat', 'pengaduan'],
        'cara_pengaduan'  => ['pengaduan', 'aduan', 'complain', 'keluhan', 'protes', 'cara melapor'],

        // Berita & Kegiatan — urutan spesifik dulu
        'berita'          => ['berita', 'informasi terkini', 'kabar', 'warta', 'news'],
        'agenda_spesifik' => [
            'jadwal senam', 'jadwal posyandu', 'jadwal gotong royong', 'jadwal rapat',
            'jadwal musyawarah', 'jadwal pelatihan', 'jadwal pengajian', 'jadwal kerja bakti',
            'senam kapan', 'posyandu kapan', 'rapat kapan', 'musyawarah kapan',
            'kapan senam', 'kapan posyandu', 'kapan rapat', 'kapan gotong royong',
            'kapan musyawarah', 'kapan pelatihan', 'kapan pengajian',
        ],
        'agenda'          => ['agenda', 'kegiatan', 'acara', 'jadwal', 'event', 'program kegiatan'],

        // Dokumen, PPID, SAKIP, Zona Integritas & Wilayah
        'dokumen'         => ['dokumen', 'file', 'berkas', 'unduh', 'download', 'arsip desa', 'publikasi'],
        'ppid'            => ['ppid', 'informasi publik', 'pejabat pengelola informasi', 'permohonan informasi', 'keberatan informasi', 'informasi berkala', 'informasi serta merta', 'informasi setiap saat', 'informasi dikecualikan'],
        'sakip'           => ['sakip', 'laporan kinerja', 'perjanjian kinerja', 'akuntabilitas kinerja'],
        'zona_integritas' => ['zona integritas', 'anti korupsi', 'anti gratifikasi', 'benturan kepentingan', 'whistle blowing', 'whistleblowing', 'wbs', 'penyalahgunaan wewenang'],
        'wilayah'         => ['dusun', 'wilayah desa', 'pembagian wilayah', 'per wilayah', 'rt rw'],

        // Program & Pembangunan
        'program'         => ['program', 'pembangunan', 'proyek', 'infrastruktur', 'kegiatan desa', 'rencana desa'],
        'statistik'       => ['statistik', 'data penduduk', 'jumlah penduduk', 'demografi', 'kependudukan', 'populasi'],

        // Fitur Website
        'website'         => ['website', 'web', 'portal', 'fitur', 'menu', 'halaman', 'situs', 'cara menggunakan', 'navigasi', 'aplikasi'],
        'ai_desa'         => ['ai desa', 'asisten ai', 'kecerdasan buatan', 'chatbot', 'bot desa', 'cara tanya', 'cara pakai ai'],

        // FAQ Umum
        'jam_layanan'     => ['jam', 'buka', 'tutup', 'hari kerja', 'operasional', 'waktu pelayanan'],
    ];

    /**
     * Peta kata kunci kategori kegiatan → keyword pencarian di kolom 'category' / 'title'.
     * Digunakan oleh answerAgendaSpesifik untuk mencari event spesifik.
     */
    private const EVENT_CATEGORY_MAP = [
        'senam'         => ['senam'],
        'posyandu'      => ['posyandu'],
        'gotong royong' => ['gotong royong', 'kerja bakti'],
        'rapat'         => ['rapat'],
        'musyawarah'    => ['musyawarah'],
        'pelatihan'     => ['pelatihan'],
        'pengajian'     => ['pengajian', 'keagamaan'],
        'penyuluhan'    => ['penyuluhan'],
        'vaksin'        => ['vaksin', 'imunisasi'],
        'budaya'        => ['budaya', 'seni', 'budaya'],
    ];

    /**
     * Coba jawab pertanyaan. Kembalikan array hasil atau null jika tidak ada topik yang cocok.
     *
     * @return array{reply:string,sources:array<int,array<string,mixed>>,found:bool}|null
     */
    public function answer(string $question, array $history = []): ?array
    {
        if (config('ai.domain_guardrail.enabled', true) && DomainGuardrail::isOutOfDomain($question)) {
            return null;
        }

        if (DomainGuardrail::isGreeting($question)) {
            return [
                'reply'   => DomainGuardrail::greetingReply($question),
                'sources' => [],
                'found'   => true,
            ];
        }

        $q = mb_strtolower(trim($question));

        // Deteksi topik dengan bobot
        $topic = $this->detectTopic($q);

        // Topik hanya dijawab bila pertanyaannya memang tentang topik itu. Pertanyaan spesifik yang
        // kebetulan memuat satu kata kunci (mis. "anggaran pembangunan gedung olahraga") tidak
        // boleh dijawab dengan daftar umum; biarkan berakhir di pesan "tidak ditemukan".
        if ($topic !== null && $this->isFocused($q, $topic)) {
            return $this->respond($topic, $q);
        }

        // Tidak ada topik yang cocok: coba routing berbasis kalimat.
        return $this->answerGenericQuestion($q, $history);
    }

    /**
     * @return array{reply:string,sources:array<int,array<string,mixed>>,found:bool}|null
     */
    private function respond(string $topic, string $q): ?array
    {
        return match ($topic) {
            'profil_desa'    => $this->answerProfilDesa(),
            'visi_misi'      => $this->answerVisiMisi(),
            'sejarah'        => $this->answerSejarah(),
            'perangkat'      => $this->answerPerangkat(),
            'kontak'         => $this->answerKontak(),
            'layanan_umum'   => $this->answerLayananUmum(),
            'cara_laporan', 'cara_pengaduan' => $this->answerCaraPengaduan(),
            'berita'         => $this->answerBerita(),
            'agenda_spesifik'=> $this->answerAgendaSpesifik($q),
            'agenda'         => $this->answerAgenda($q),
            'dokumen'        => $this->answerDokumen(),
            'ppid'           => $this->answerPpid(),
            'sakip'          => $this->answerSakip(),
            'zona_integritas'=> $this->answerZonaIntegritas(),
            'wilayah'        => $this->answerWilayah(),
            'program'        => $this->answerProgram(),
            'statistik'      => $this->answerStatistik(),
            'website'        => $this->answerWebsite(),
            'ai_desa'        => $this->answerTentangAi(),
            'jam_layanan'    => $this->answerJamLayanan(),
            default          => null,
        };
    }

    /**
     * Apakah kata inti pertanyaan hampir seluruhnya dikenali oleh topik ini? Toleransi satu kata
     * asing (mis. "cara pakai website ini" -> "pakai").
     *
     * @param  array<int, string>  $extraKeywords
     */
    private function isFocused(string $q, string $topic, array $extraKeywords = []): bool
    {
        return QuestionFocus::isFocused($q, array_merge(self::TOPICS[$topic] ?? [], $extraKeywords), 1);
    }

    // ─── Topic Detection ─────────────────────────────────────────────────────

    private function detectTopic(string $q): ?string
    {
        $scores = [];

        foreach (self::TOPICS as $topic => $keywords) {
            $score = 0;
            foreach ($keywords as $kw) {
                if (str_contains($q, $kw)) {
                    // Longer keyword = higher weight (more specific)
                    $score += mb_strlen($kw);
                }
            }
            if ($score > 0) {
                $scores[$topic] = $score;
            }
        }

        if (empty($scores)) {
            return null;
        }

        arsort($scores);

        return array_key_first($scores);
    }

    /**
     * Smart catch-all: tangani pertanyaan yang tidak cocok topik manapun.
     * Strategi: deteksi intent dari kata tanya → routing ke handler yang tepat.
     * Hampir semua pertanyaan tentang desa/website akan ditangkap di sini.
     */
    private function answerGenericQuestion(string $q, array $history): ?array
    {
        // ── Sub-routing berbasis kata kunci dalam kalimat ───────────────
        $routingMap = [
            // Laporan & pengaduan
            'cara_pengaduan' => ['laporan', 'melaporkan', 'melapor', 'pengaduan', 'aduan', 'keluhan', 'protes', 'komplain'],
            // Layanan & administrasi
            'layanan_umum'   => ['mengurus', 'mengajukan', 'permohonan', 'administrasi', 'membuat surat', 'buat surat', 'urus surat'],
            // Profil
            'profil_desa'    => ['profil', 'tentang', 'desa ini', 'penambangan', 'balongbendo', 'sidoarjo', 'kecamatan', 'kabupaten'],
            // Perangkat
            'perangkat'      => ['kepala desa', 'kades', 'perangkat', 'pamong', 'aparatur', 'pejabat', 'staf'],
            // Kontak
            'kontak'         => ['kontak', 'telepon', 'hubungi', 'alamat', 'email', 'jam buka'],
            // Berita
            'berita'         => ['berita', 'pengumuman', 'kabar', 'informasi terbaru', 'terkini'],
            // Agenda spesifik (prioritas lebih tinggi dari agenda umum)
            'agenda_spesifik'=> ['senam', 'posyandu', 'gotong royong', 'kerja bakti', 'musyawarah', 'rapat desa', 'penyuluhan', 'pelatihan', 'pengajian', 'vaksin', 'imunisasi'],
            // Agenda
            'agenda'         => ['kegiatan', 'acara', 'agenda', 'jadwal', 'event'],
            // Dokumen, PPID, SAKIP, Zona Integritas & Wilayah
            'dokumen'        => ['dokumen', 'unduh', 'download', 'berkas', 'file', 'apbdes', 'rkpdes'],
            'ppid'           => ['ppid', 'informasi publik', 'permohonan informasi', 'keberatan informasi'],
            'sakip'          => ['sakip', 'laporan kinerja', 'perjanjian kinerja', 'akuntabilitas kinerja'],
            'zona_integritas'=> ['zona integritas', 'anti korupsi', 'anti gratifikasi', 'whistle blowing', 'whistleblowing', 'wbs'],
            'wilayah'        => ['dusun', 'wilayah desa', 'pembagian wilayah'],
            // Program
            'program'        => ['program', 'pembangunan', 'proyek', 'infrastruktur', 'progres'],
            // Website
            'website'        => ['fitur', 'menu', 'halaman', 'ada apa', 'apa saja', 'bisa apa', 'cara pakai', 'cara guna', 'panduan'],
            // AI
            'ai_desa'        => ['ai', 'bot', 'asisten', 'cara tanya', 'cara pakai ai'],
            // Jam layanan
            'jam_layanan'    => ['jam', 'buka', 'tutup', 'hari kerja', 'operasional'],
            // Statistik
            'statistik'      => ['penduduk', 'data warga', 'populasi', 'jumlah warga', 'demografi', 'statistik'],
            // Visi misi
            'visi_misi'      => ['visi', 'misi', 'tujuan', 'cita-cita'],
            // Sejarah
            'sejarah'        => ['sejarah', 'asal usul', 'berdiri', 'didirikan'],
        ];

        foreach ($routingMap as $handler => $keywords) {
            foreach ($keywords as $kw) {
                if (str_contains($q, $kw)) {
                    // Kata kunci cocok belum cukup: pertanyaannya harus memang tentang topik ini.
                    if (! $this->isFocused($q, $handler, $keywords)) {
                        break; // coba handler berikutnya
                    }

                    return $this->respond($handler, $q);
                }
            }
        }

        // Tidak ada topik desa yang dikenali. JANGAN mengarang jawaban/panduan dengan found=true
        // (mis. untuk "Siapa presiden Amerika Serikat?" atau "Berapa harga emas hari ini?");
        // kembalikan null agar sistem menampilkan pesan "tidak ditemukan" yang sebenarnya.
        return null;
    }

    // ─── Topic Handlers ───────────────────────────────────────────────────────

    private function answerProfilDesa(): array
    {
        $profile = VillageProfile::current();
        $name = $profile->village_name ?? 'Desa Penambangan';
        $district = $profile->district_name ?? 'Kecamatan Balongbendo';
        $regency = $profile->regency_name ?? 'Kabupaten Sidoarjo';
        $province = $profile->province_name ?? 'Jawa Timur';

        $text = "{$name} adalah sebuah desa yang terletak di {$district}, {$regency}, Provinsi {$province}.";

        if ($profile->dusun_count) {
            $text .= " Desa ini terdiri dari {$profile->dusun_count} dusun.";
        }

        if ($profile->welcome_message) {
            $text .= "\n\n" . Str::limit($profile->welcome_message, 300);
        }

        if ($profile->office_address) {
            $text .= "\n\n📍 Kantor Desa: {$profile->office_address}";
        }

        return [
            'reply'   => $text,
            'sources' => [['title' => "Profil {$name}", 'url' => route('public.profil.struktur')]],
            'found'   => true,
        ];
    }

    private function answerVisiMisi(): array
    {
        $profile = VillageProfile::current();
        $name = $profile->village_name ?? 'Desa Penambangan';

        if (! $profile->vision && empty($profile->missions)) {
            return [
                'reply'   => "Visi dan misi {$name} belum dipublikasikan di portal ini. Silakan hubungi kantor desa untuk informasi lebih lanjut.",
                'sources' => [['title' => "Visi Misi {$name}", 'url' => route('public.profil.visi-misi')]],
                'found'   => true,
            ];
        }

        $reply = '';
        if ($profile->vision) {
            $reply .= "**Visi {$name}:**\n{$profile->vision}\n\n";
        }

        if (! empty($profile->missions)) {
            $reply .= "**Misi:**\n";
            foreach ((array) $profile->missions as $i => $misi) {
                $reply .= ($i + 1).'. '.$misi."\n";
            }
        }

        return [
            'reply'   => trim($reply),
            'sources' => [['title' => "Visi & Misi {$name}", 'url' => route('public.profil.visi-misi')]],
            'found'   => true,
        ];
    }

    private function answerSejarah(): array
    {
        $profile = VillageProfile::current();
        $name = $profile->village_name ?? 'Desa Penambangan';

        if ($profile->history) {
            return [
                'reply'   => "**Sejarah {$name}:**\n\n".Str::limit($profile->history, 600),
                'sources' => [['title' => "Sejarah {$name}", 'url' => route('public.profil.sejarah')]],
                'found'   => true,
            ];
        }

        return [
            'reply'   => "Informasi sejarah {$name} dapat dilihat lengkap di halaman Sejarah Desa. Silakan kunjungi halaman tersebut untuk membaca riwayat dan perkembangan desa.",
            'sources' => [['title' => "Sejarah {$name}", 'url' => route('public.profil.sejarah')]],
            'found'   => true,
        ];
    }

    private function answerPerangkat(): array
    {
        $officials = VillageOfficial::where('is_active', true)->orderBy('order_number')->get();

        if ($officials->isEmpty()) {
            return [
                'reply'   => "Data perangkat desa belum tersedia di portal ini. Silakan kunjungi kantor desa untuk informasi struktur organisasi.",
                'sources' => [['title' => 'Struktur Organisasi', 'url' => route('public.profil.struktur')]],
                'found'   => true,
            ];
        }

        $lines = $officials->map(fn ($o) =>
            "• **{$o->name}** — {$o->position}"
        )->implode("\n");

        return [
            'reply'   => "**Perangkat Desa Penambangan yang aktif:**\n\n{$lines}\n\nInfo lengkap tersedia di halaman Struktur Organisasi.",
            'sources' => [['title' => 'Struktur Organisasi Desa', 'url' => route('public.profil.struktur')]],
            'found'   => true,
        ];
    }

    private function answerKontak(): array
    {
        $profile = VillageProfile::current();
        $name = $profile->village_name ?? 'Desa Penambangan';

        $lines = [];
        if ($profile->office_address) {
            $lines[] = "📍 **Alamat:** {$profile->office_address}";
        } else {
            $lines[] = "📍 **Alamat:** Desa Penambangan, Kec. Balongbendo, Kab. Sidoarjo, Jawa Timur";
        }
        if ($profile->office_phone) {
            $lines[] = "📞 **Telepon:** {$profile->office_phone}";
        }
        if ($profile->office_email) {
            $lines[] = "📧 **Email:** {$profile->office_email}";
        }
        if ($profile->service_hours) {
            $lines[] = "🕐 **Jam Pelayanan:** {$profile->service_hours}";
        } else {
            $lines[] = "🕐 **Jam Pelayanan:** Senin–Jumat, 08.00–15.00 WIB";
        }

        return [
            'reply'   => "**Kontak Kantor Desa {$name}:**\n\n".implode("\n", $lines),
            'sources' => [['title' => "Kontak {$name}", 'url' => route('public.home')]],
            'found'   => true,
        ];
    }

    private function answerLayananUmum(): array
    {
        $types = LetterType::where('is_active', true)->orderBy('name')->take(8)->get();

        $listSurat = $types->isNotEmpty()
            ? $types->map(fn ($t) => "• {$t->name}")->implode("\n")
            : '• Silakan cek menu Layanan untuk daftar terkini.';

        return [
            'reply' => "**Cara Menggunakan Layanan Surat Online:**\n\n".
                "1. Kunjungi menu **Layanan → Permohonan Surat**\n".
                "2. Pilih jenis surat yang dibutuhkan\n".
                "3. Isi formulir dengan data diri yang benar\n".
                "4. Unggah dokumen persyaratan (KTP, KK, dll.)\n".
                "5. Klik **Kirim Permohonan** dan catat nomor permohonan Anda\n".
                "6. Cek status lewat menu **Layanan → Cek Status**\n\n".
                "**Jenis surat yang tersedia:**\n{$listSurat}\n\n".
                "Tanyakan nama surat tertentu untuk melihat persyaratan lengkapnya.",
            'sources' => [['title' => 'Layanan Surat Desa', 'url' => route('public.layanan.index')]],
            'found'   => true,
        ];
    }

    private function answerCaraPengaduan(): array
    {
        return [
            'reply' => "**Cara Membuat Laporan / Pengaduan ke Desa:**\n\n".
                "Anda dapat menyampaikan laporan, keluhan, atau pengaduan melalui:\n\n".
                "**🖥️ Online (portal ini):**\n".
                "1. Klik menu **Pengaduan** di navigasi atas\n".
                "2. Isi formulir dengan: nama, kontak, kategori masalah, dan uraian laporan\n".
                "3. Lampirkan foto/bukti jika ada (opsional)\n".
                "4. Submit dan catat kode tracking untuk memantau tindak lanjut\n\n".
                "**🏢 Langsung ke kantor desa:**\n".
                "Datang ke kantor desa pada hari Senin–Jumat, pukul 08.00–15.00 WIB.\n\n".
                "**Jenis laporan yang bisa disampaikan:**\n".
                "• Kerusakan infrastruktur (jalan, saluran air, dll.)\n".
                "• Masalah ketertiban umum\n".
                "• Keluhan pelayanan publik\n".
                "• Saran dan aspirasi pembangunan desa",
            'sources' => [['title' => 'Form Pengaduan Desa', 'url' => route('public.pengaduan.create')]],
            'found'   => true,
        ];
    }

    private function answerBerita(): array
    {
        $berita = News::published()->villageOnly()->with('newsCategory')
            ->latest('published_at')->take(5)->get();

        if ($berita->isEmpty()) {
            return [
                'reply'   => "Belum ada berita terkini yang dipublikasikan. Silakan kunjungi halaman Berita untuk informasi terbaru dari Desa Penambangan.",
                'sources' => [['title' => 'Berita Desa', 'url' => route('public.berita.index')]],
                'found'   => true,
            ];
        }

        $list = $berita->map(fn ($n) =>
            "• **{$n->title}**" .
            ($n->published_at ? ' — ' . $n->published_at->locale('id')->diffForHumans() : '') .
            ($n->newsCategory ? " [{$n->newsCategory->name}]" : '')
        )->implode("\n");

        return [
            'reply'   => "**Berita Terkini Desa Penambangan:**\n\n{$list}\n\nBaca selengkapnya di halaman Berita.",
            'sources' => [['title' => 'Berita Desa Penambangan', 'url' => route('public.berita.index')]],
            'found'   => true,
        ];
    }

    /**
     * Jawab pertanyaan agenda umum. Bila pertanyaan menyebut kategori spesifik,
     * delegasikan ke answerAgendaSpesifik.
     */
    private function answerAgenda(string $q = ''): array
    {
        // Cek apakah pertanyaan menyebut kategori tertentu → delegasi ke handler spesifik
        if ($q !== '') {
            foreach (self::EVENT_CATEGORY_MAP as $label => $aliases) {
                foreach ($aliases as $alias) {
                    if (str_contains($q, $alias)) {
                        return $this->answerAgendaSpesifik($q);
                    }
                }
            }
        }

        $events = VillageEvent::where('is_public', true)
            ->where('start_at', '>=', now())
            ->orderBy('start_at')
            ->take(5)
            ->get();

        if ($events->isEmpty()) {
            return [
                'reply'   => "Tidak ada kegiatan/agenda mendatang yang dijadwalkan saat ini. Pantau terus halaman Agenda untuk informasi terbaru.",
                'sources' => [['title' => 'Agenda Desa', 'url' => route('public.agenda')]],
                'found'   => true,
            ];
        }

        $list = $events->map(fn ($e) => $this->formatEvent($e))->implode("\n\n");

        return [
            'reply'   => "**Agenda Mendatang Desa Penambangan:**\n\n{$list}",
            'sources' => [['title' => 'Agenda Desa', 'url' => route('public.agenda')]],
            'found'   => true,
        ];
    }

    /**
     * Cari dan jawab agenda berdasarkan kategori kegiatan yang disebut di pertanyaan.
     * Contoh: "jadwal senam", "kapan posyandu", "jadwal gotong royong".
     */
    private function answerAgendaSpesifik(string $q): array
    {
        // Tentukan kategori yang dicari
        $matchedLabel = null;
        $matchedAliases = [];

        foreach (self::EVENT_CATEGORY_MAP as $label => $aliases) {
            foreach ($aliases as $alias) {
                if (str_contains($q, $alias)) {
                    $matchedLabel = $label;
                    $matchedAliases = $aliases;
                    break 2;
                }
            }
        }

        // Cari event yang cocok (di kolom category dan title)
        $query = VillageEvent::where('is_public', true)
            ->where('start_at', '>=', now())
            ->orderBy('start_at')
            ->take(5);

        if ($matchedAliases) {
            $query->where(function ($q) use ($matchedAliases) {
                foreach ($matchedAliases as $alias) {
                    $q->orWhereRaw('LOWER(category) LIKE ?', ['%'.mb_strtolower($alias).'%'])
                      ->orWhereRaw('LOWER(title) LIKE ?', ['%'.mb_strtolower($alias).'%']);
                }
            });
        }

        $events = $query->get();

        $labelDisplay = $matchedLabel ? ucfirst($matchedLabel) : 'kegiatan tersebut';

        if ($events->isEmpty()) {
            // Coba cari termasuk event yang sudah lewat (3 terbaru) untuk informasi
            $past = VillageEvent::where('is_public', true)
                ->where(function ($q) use ($matchedAliases) {
                    foreach ($matchedAliases as $alias) {
                        $q->orWhereRaw('LOWER(category) LIKE ?', ['%'.mb_strtolower($alias).'%'])
                          ->orWhereRaw('LOWER(title) LIKE ?', ['%'.mb_strtolower($alias).'%']);
                    }
                })
                ->orderByDesc('start_at')
                ->first();

            $reply = "Belum ada jadwal **{$labelDisplay}** yang terdaftar untuk waktu mendatang.";
            if ($past) {
                $reply .= "\n\nTerakhir diadakan: **{$past->title}** pada ".
                    Carbon::parse($past->start_at)->locale('id')->translatedFormat('l, j F Y H:i').' WIB'.
                    ($past->location ? " di {$past->location}" : '').'.';
            }
            $reply .= "\n\nPantau halaman Agenda untuk jadwal selanjutnya.";

            return [
                'reply'   => $reply,
                'sources' => [['title' => 'Agenda Desa', 'url' => route('public.agenda')]],
                'found'   => true,
            ];
        }

        $list = $events->map(fn ($e) => $this->formatEvent($e))->implode("\n\n");

        $heading = $events->count() === 1
            ? "Jadwal **{$labelDisplay}** berikutnya:"
            : "Jadwal **{$labelDisplay}** mendatang ({$events->count()} kegiatan):";

        return [
            'reply'   => "{$heading}\n\n{$list}",
            'sources' => [['title' => 'Agenda Desa', 'url' => route('public.agenda')]],
            'found'   => true,
        ];
    }

    /**
     * Format satu event menjadi teks ringkas dengan tanggal, jam, dan lokasi.
     */
    private function formatEvent(VillageEvent $e): string
    {
        $start = Carbon::parse($e->start_at)->locale('id');
        $dateStr = $start->translatedFormat('l, j F Y');
        $timeStr = $start->format('H:i');

        // Tampilkan jam hanya jika bukan tengah malam tepat (berarti jam tidak diset)
        $showTime = $start->format('H:i') !== '00:00';

        $line = "• **{$e->title}**";
        $line .= "\n  📅 {$dateStr}";
        if ($showTime) {
            $line .= " pukul {$timeStr} WIB";
        }
        if ($e->end_at) {
            $end = Carbon::parse($e->end_at);
            if ($showTime && $end->format('H:i') !== '00:00') {
                $line .= " – ".$end->format('H:i').' WIB';
            }
        }
        if ($e->location) {
            $line .= "\n  📍 {$e->location}";
        }
        if ($e->category) {
            $line .= "\n  🏷️ {$e->category}";
        }

        return $line;
    }

    private function answerDokumen(): array
    {
        $total = Document::public()->count();
        $categories = DocumentCategory::all()->filter(function ($c) {
            return Document::public()->where('category_id', $c->id)->exists();
        });

        $catList = $categories->map(function ($c) {
            $count = Document::public()->where('category_id', $c->id)->count();
            return "• {$c->name} ({$count} dokumen)";
        })->implode("\n");

        $reply = "**Dokumen Publik Desa Penambangan:**\n\n";
        if ($total > 0) {
            $reply .= "Tersedia **{$total} dokumen** publik yang bisa diunduh, meliputi:\n\n";
            $reply .= $catList ?: "• Berbagai kategori dokumen resmi desa";
        } else {
            $reply .= "Dokumen publik dapat ditemukan di halaman Dokumen.";
        }
        $reply .= "\n\nCara mengunduh: Kunjungi halaman Dokumen → pilih kategori → klik dokumen → tombol Unduh.";

        return [
            'reply'   => $reply,
            'sources' => [['title' => 'Dokumen Publik Desa', 'url' => route('public.knowledge.index')]],
            'found'   => true,
        ];
    }

    private function answerPpid(): array
    {
        return [
            'reply'   => "**PPID (Pejabat Pengelola Informasi dan Dokumentasi) Desa Penambangan:**\n\n"
                ."PPID menyediakan akses informasi publik desa meliputi Informasi Berkala, Informasi Serta Merta, Informasi Setiap Saat, serta layanan Permohonan Informasi dan Keberatan Informasi.\n\n"
                ."Kunjungi menu **PPID** di navigasi atas atau ajukan permohonan informasi melalui kanal resmi portal ini.",
            'sources' => [['title' => 'Profil PPID Desa', 'url' => route('public.page', ['section' => 'ppid', 'slug' => 'profil-ppid'])]],
            'found'   => true,
        ];
    }

    private function answerSakip(): array
    {
        return [
            'reply'   => "**SAKIP (Sistem Akuntabilitas Kinerja Instansi Pemerintah) Desa Penambangan:**\n\n"
                ."Laporan kinerja, perjanjian kinerja, realisasi APBDes, dan progres program pembangunan per tahun dapat diakses melalui menu **Dokumen → SAKIP** di portal ini.",
            'sources' => [['title' => 'SAKIP Desa Penambangan', 'url' => route('public.sakip.index')]],
            'found'   => true,
        ];
    }

    private function answerZonaIntegritas(): array
    {
        return [
            'reply'   => "**Zona Integritas Desa Penambangan:**\n\n"
                ."Pemerintah Desa Penambangan berkomitmen mewujudkan tata kelola bersih melalui kebijakan Anti Korupsi, Anti Gratifikasi, Pengendalian Benturan Kepentingan, Pencegahan Penyalahgunaan Wewenang, serta layanan **Whistle Blowing System (WBS)**.",
            'sources' => [['title' => 'Zona Integritas Desa', 'url' => route('public.page.section', ['section' => 'zona-integritas'])]],
            'found'   => true,
        ];
    }

    private function answerWilayah(): array
    {
        return [
            'reply'   => "**Data Wilayah & Dusun Desa Penambangan:**\n\n"
                ."Data agregat kependudukan per dusun serta sebaran per RT/RW dapat dilihat secara lengkap pada menu **Data Statistik → Data Per Wilayah (Dusun)** dan **Data Per RT/RW**.",
            'sources' => [['title' => 'Data Per Wilayah (Dusun)', 'url' => route('public.statistik', ['kind' => 'wilayah'])]],
            'found'   => true,
        ];
    }

    private function answerProgram(): array
    {
        $programs = VillageProgram::with('developmentProgresses')
            ->whereIn('status', ['ongoing', 'planned'])
            ->orderByDesc('updated_at')
            ->take(6)
            ->get();

        if ($programs->isEmpty()) {
            return [
                'reply'   => "Data program pembangunan desa belum tersedia secara publik. Silakan kunjungi kantor desa untuk informasi lebih lanjut.",
                'sources' => [['title' => 'Portal Desa', 'url' => route('public.home')]],
                'found'   => true,
            ];
        }

        $list = $programs->map(function ($p) {
            $progress = $p->developmentProgresses->first()?->percentage ?? 0;
            $status = match ($p->status) {
                'ongoing'   => '🔄 Berjalan',
                'planned'   => '📋 Direncanakan',
                'completed' => '✅ Selesai',
                default     => ucfirst($p->status),
            };
            $budget = $p->budget_planned > 0
                ? ' | Anggaran: Rp '.number_format((float)$p->budget_planned, 0, ',', '.')
                : '';
            $prog = $progress > 0 ? " | Progress: {$progress}%" : '';
            return "• **{$p->name}** — {$status}{$budget}{$prog}";
        })->implode("\n");

        return [
            'reply'   => "**Program Pembangunan Desa Penambangan:**\n\n{$list}",
            'sources' => [['title' => 'Portal Desa Penambangan', 'url' => route('public.home')]],
            'found'   => true,
        ];
    }

    private function answerStatistik(): array
    {
        // Ambil data statistik dari cache/DB langsung
        try {
            $stats = app(StatisticsService::class)->overview();
            $total     = number_format((int) ($stats['population'] ?? 0), 0, ',', '.');
            $laki      = number_format((int) ($stats['male'] ?? 0), 0, ',', '.');
            $perempuan = number_format((int) ($stats['female'] ?? 0), 0, ',', '.');
            $kk        = number_format((int) ($stats['families'] ?? 0), 0, ',', '.');

            if (($stats['population'] ?? 0) > 0) {
                return [
                    'reply'   => "**Statistik Kependudukan Desa Penambangan:**\n\n"
                        ."• Total penduduk: **{$total} jiwa**\n"
                        ."• Laki-laki: **{$laki}** | Perempuan: **{$perempuan}**\n"
                        ."• Jumlah KK: **{$kk}**\n\n"
                        ."Data lengkap (per dusun, pendidikan, pekerjaan) tersedia di halaman **Statistik**.",
                    'sources' => [['title' => 'Statistik Desa Penambangan', 'url' => route('public.statistik')]],
                    'found'   => true,
                ];
            }
        } catch (\Throwable $e) {
            // Fallback ke arahan halaman jika query gagal
        }

        return [
            'reply'   => "Data statistik kependudukan Desa Penambangan tersedia di halaman **Statistik**. Di sana Anda bisa melihat:\n\n"
                ."• Jumlah penduduk berdasarkan jenis kelamin\n"
                ."• Distribusi usia penduduk\n"
                ."• Data keluarga dan kepala keluarga\n"
                ."• Perkembangan penduduk dari waktu ke waktu\n\n"
                ."Kunjungi menu **Statistik** di navigasi utama untuk data lengkap.",
            'sources' => [['title' => 'Statistik Desa', 'url' => route('public.statistik')]],
            'found'   => true,
        ];
    }

    private function answerWebsite(): array
    {
        return [
            'reply' => "**Portal Desa Penambangan — Panduan Fitur:**\n\n".
                "🏠 **Beranda** — Ringkasan informasi, berita terkini, dan statistik desa\n".
                "📰 **Berita** — Berita dan pengumuman resmi dari desa\n".
                "📄 **Dokumen** — Unduh dokumen publik (APBDes, RKPDes, SOP, dll.)\n".
                "📋 **Layanan** — Ajukan surat & permohonan administrasi secara online\n".
                "📢 **Pengaduan** — Sampaikan keluhan atau laporan kepada desa\n".
                "📊 **Statistik** — Data kependudukan dan demografi desa\n".
                "📅 **Agenda** — Jadwal kegiatan dan acara desa\n".
                "🖼️ **Galeri** — Foto kegiatan dan dokumentasi desa\n".
                "👤 **Profil** — Sejarah, visi-misi, dan struktur organisasi desa\n".
                "🤖 **AI Desa (halaman ini)** — Tanya jawab interaktif tentang desa\n\n".
                "Gunakan menu navigasi di atas atau tanyakan langsung kepada saya!",
            'sources' => [['title' => 'Portal Desa Penambangan', 'url' => route('public.home')]],
            'found'   => true,
        ];
    }

    private function answerTentangAi(): array
    {
        return [
            'reply' => "**Tentang AI Desa Penambangan:**\n\n".
                "AI Desa adalah asisten digital yang bisa menjawab pertanyaan Anda seputar:\n\n".
                "✅ Informasi dan profil desa\n".
                "✅ Layanan surat dan administrasi (persyaratan, prosedur)\n".
                "✅ Isi dokumen publik (APBDes, RKPDes, SOP, dll.)\n".
                "✅ Program pembangunan desa\n".
                "✅ Berita, agenda, dan kegiatan desa\n".
                "✅ Cara pengaduan dan pelaporan\n\n".
                "**Cara menggunakan:** Ketik pertanyaan Anda secara natural, misalnya:\n".
                "• \"Apa syarat surat domisili?\"\n".
                "• \"Bagaimana cara mengajukan pengaduan?\"\n".
                "• \"Berapa anggaran APBDes tahun ini?\"\n\n".
                "💡 **Tips:** Pertanyaan yang spesifik menghasilkan jawaban yang lebih akurat!\n\n".
                "⚠️ AI ini dikhususkan untuk layanan & informasi **Desa Penambangan** serta hanya menjawab berdasarkan data dan dokumen resmi desa.",
            'sources' => [['title' => 'AI Desa Penambangan', 'url' => route('public.ai-desa.chat')]],
            'found'   => true,
        ];
    }

    private function answerJamLayanan(): array
    {
        $profile = VillageProfile::current();
        $jam = $profile->service_hours ?? 'Senin – Jumat, pukul 08.00 – 15.00 WIB';

        return [
            'reply'   => "**Jam Pelayanan Kantor Desa Penambangan:**\n\n🕐 {$jam}\n\n".
                "Untuk layanan surat dan administrasi, Anda juga dapat mengajukan secara **online** melalui menu Layanan di portal ini kapan saja.",
            'sources' => [['title' => 'Layanan Desa', 'url' => route('public.layanan.index')]],
            'found'   => true,
        ];
    }
}
