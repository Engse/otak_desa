<?php

namespace Database\Seeders;

use App\Models\SitePage;
use App\Support\HtmlSanitizer;
use Illuminate\Database\Seeder;

/**
 * Halaman informasi menu portal (Profil, Layanan, PPID, Inovasi, Pengaduan,
 * Zona Integritas). Isi bersifat EDUKATIF/DEMO - ditandai jelas - dan harus
 * disesuaikan dengan dokumen resmi desa sebelum dipakai publik.
 */
class SitePageSeeder extends Seeder
{
    public function run(): void
    {
        $order = [];

        foreach ($this->pages() as [$section, $slug, $title, $summary, $paragraphs, $list]) {
            $order[$section] = ($order[$section] ?? 0) + 1;

            $body = '';
            foreach ($paragraphs as $paragraph) {
                $body .= '<p>'.e($paragraph).'</p>';
            }
            if ($list) {
                $body .= '<ul>'.implode('', array_map(fn ($item) => '<li>'.e($item).'</li>', $list)).'</ul>';
            }
            $body .= '<p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>';

            SitePage::updateOrCreate(
                ['section' => $section, 'slug' => $slug],
                ['title' => $title, 'summary' => $summary, 'body' => HtmlSanitizer::clean($body), 'sort_order' => $order[$section], 'is_published' => true]
            );
        }
    }

    /** @return array<int, array{0:string,1:string,2:string,3:string,4:array<int,string>,5:array<int,string>}> */
    private function pages(): array
    {
        $ppid = 'ppid';
        $zi = 'zona-integritas';

        return [
            // ---------- PROFIL ----------
            ['profil', 'kepala-desa', 'Kepala Desa', 'Profil singkat pimpinan pemerintah desa.', [
                'Kepala Desa adalah pimpinan penyelenggara pemerintahan desa yang dipilih langsung oleh warga melalui pemilihan kepala desa. Kepala Desa bertanggung jawab atas pemerintahan, pembangunan, pembinaan kemasyarakatan, dan pemberdayaan masyarakat.',
                'Nama, masa jabatan, dan riwayat lengkap Kepala Desa yang sedang menjabat dapat dilihat pada halaman Struktur Pemerintahan Desa.',
            ], []],
            ['profil', 'perangkat-desa', 'Perangkat Desa', 'Unsur pembantu Kepala Desa dalam menjalankan pemerintahan.', [
                'Perangkat desa membantu Kepala Desa melaksanakan tugas pemerintahan. Perangkat desa terdiri atas sekretariat desa, pelaksana kewilayahan, dan pelaksana teknis.',
            ], ['Sekretaris Desa dan kepala urusan (Keuangan, Umum & Perencanaan)', 'Kepala seksi (Pemerintahan, Kesejahteraan & Pelayanan)', 'Kepala dusun sebagai pelaksana kewilayahan']],
            ['profil', 'tugas-dan-fungsi', 'Tugas dan Fungsi', 'Pembagian tugas pokok dan fungsi pemerintah desa.', [
                'Pemerintah desa menyelenggarakan urusan pemerintahan, pembangunan, pembinaan kemasyarakatan, dan pemberdayaan masyarakat berdasarkan prinsip transparansi, akuntabilitas, dan partisipasi.',
            ], ['Kepala Desa: memimpin penyelenggaraan pemerintahan dan menetapkan peraturan desa bersama BPD', 'Sekretaris Desa: membantu administrasi, tata usaha, dan pelayanan', 'Kaur & Kasi: melaksanakan urusan teknis sesuai bidangnya']],
            ['profil', 'program-desa', 'Program Desa', 'Ringkasan program pembangunan dan pemberdayaan.', [
                'Program desa disusun melalui musyawarah desa dan dituangkan dalam RPJMDes serta RKPDes tahunan. Pantau progres pembangunan dan realisasi anggaran secara terbuka pada menu SAKIP dan Statistik Pembangunan.',
            ], ['Infrastruktur: jalan dusun, drainase, penerangan jalan', 'Pemberdayaan: pelatihan UMKM digital, bank sampah', 'Kesehatan & sosial: posyandu, bantuan sosial']],
            ['profil', 'prestasi-desa', 'Prestasi Desa', 'Catatan penghargaan dan capaian desa.', [
                'Kawasan wisata sungai Mangetan Kanal yang dikelola warga sempat masuk nominasi 10 besar ajang SIDO RESIK 2023 (sumber: publikasi pemerintah daerah yang tercatat pada berita portal ini).',
                'Prestasi lain akan ditambahkan oleh operator setelah dokumen penghargaan resmi tersedia.',
            ], []],
            ['profil', 'potensi-desa', 'Potensi Desa', 'Potensi ekonomi, wisata, dan sumber daya desa.', [
                'Desa Penambangan memiliki potensi ekonomi dan wisata, antara lain Pasar Surungan yang telah berdiri sejak 1912 dan direvitalisasi menjadi pasar wisata modern, serta kawasan wisata sungai Mangetan Kanal.',
                'Potensi lain, seperti UMKM makanan, kerajinan, dan pertanian, dikembangkan lewat pelatihan dan pendampingan usaha.',
            ], []],

            // ---------- LAYANAN ----------
            ['layanan', 'layanan-pemerintahan', 'Layanan Pemerintahan', 'Layanan administrasi kependudukan dan surat-menyurat.', [
                'Layanan pemerintahan mencakup surat keterangan domisili, surat pengantar, surat keterangan usaha, surat keterangan tidak mampu, dan surat keterangan kelahiran/kematian.',
                'Warga dapat mengajukan permohonan secara online melalui menu Permohonan Surat, lalu memantau statusnya dengan nomor permohonan dan nomor HP.',
            ], []],
            ['layanan', 'layanan-publik', 'Layanan Publik', 'Layanan informasi, pengaduan, dan konsultasi warga.', [
                'Layanan publik meliputi pengaduan masyarakat, permintaan informasi publik (PPID), dan konsultasi layanan di kantor desa pada jam pelayanan.',
            ], ['Pengaduan online dengan nomor dan kode cek', 'Permohonan & keberatan informasi publik', 'Asisten AI Desa untuk menanyakan persyaratan layanan']],
            ['layanan', 'standar-pelayanan', 'Standar Pelayanan', 'Persyaratan, waktu, dan alur pelayanan.', [
                'Setiap layanan memiliki persyaratan dan estimasi waktu penyelesaian yang dicantumkan pada halaman Permohonan Surat. Pelayanan tanpa pungutan biaya; laporkan bila ada permintaan pembayaran di luar ketentuan.',
            ], ['Warga mengisi formulir dan mengunggah persyaratan', 'Petugas memverifikasi berkas', 'Surat diproses, disetujui, lalu diambil di kantor desa']],
            ['layanan', 'faq-pelayanan', 'FAQ Pelayanan', 'Pertanyaan yang sering diajukan.', [
                'Berapa lama surat selesai? Umumnya 1-3 hari kerja setelah berkas lengkap, tergantung jenis surat.',
                'Apakah dikenakan biaya? Tidak. Pelayanan administrasi desa tidak dipungut biaya.',
                'Bagaimana jika berkas ditolak atau perlu diperbaiki? Status akan berubah menjadi "Perlu Perbaikan" beserta catatan petugas; unggah ulang berkas melalui petugas desa.',
            ], []],

            // ---------- PPID ----------
            [$ppid, 'profil-ppid', 'Profil PPID', 'Pejabat Pengelola Informasi dan Dokumentasi desa.', [
                'PPID Desa Penambangan bertugas mengelola, mendokumentasikan, dan melayani permintaan informasi publik sesuai Undang-Undang Keterbukaan Informasi Publik.',
            ], []],
            [$ppid, 'visi-misi-ppid', 'Visi Misi PPID', 'Arah layanan informasi publik.', [
                'Visi: terwujudnya keterbukaan informasi desa yang cepat, tepat, dan mudah diakses seluruh warga.',
            ], ['Menyediakan informasi publik yang akurat dan mutakhir', 'Menjamin hak warga memperoleh informasi', 'Memanfaatkan teknologi digital dalam layanan informasi']],
            [$ppid, 'struktur-ppid', 'Struktur PPID', 'Susunan pengelola informasi publik.', [
                'Atasan PPID: Kepala Desa. PPID Pelaksana: Sekretaris Desa dibantu operator sistem informasi desa dan staff administrasi.',
            ], []],
            [$ppid, 'sk-ppid', 'SK PPID', 'Surat keputusan penetapan PPID.', [
                'Surat Keputusan Kepala Desa tentang penetapan PPID diunggah pada menu Dokumen (kategori SK Desa) setelah ditandatangani.',
            ], []],
            [$ppid, 'maklumat-pelayanan', 'Maklumat Pelayanan', 'Janji layanan informasi kepada masyarakat.', [
                'Kami berjanji melayani permintaan informasi publik dengan ramah, tanpa diskriminasi, dan sesuai jangka waktu yang ditetapkan peraturan.',
            ], []],
            [$ppid, 'kebijakan-regulasi', 'Kebijakan & Regulasi', 'Dasar hukum keterbukaan informasi.', [
                'Layanan informasi publik mengacu pada peraturan keterbukaan informasi publik dan peraturan desa yang berlaku. Daftar peraturan desa dapat dibaca pada menu Dokumen > Peraturan Desa.',
            ], []],
            [$ppid, 'daftar-informasi-publik', 'Daftar Informasi Publik', 'Daftar informasi yang tersedia untuk publik.', [
                'Informasi publik desa dikelompokkan menjadi informasi berkala, serta merta, setiap saat, dan dikecualikan. Dokumen publik dapat dicari dan diunduh pada menu Dokumen.',
            ], []],
            [$ppid, 'informasi-berkala', 'Informasi Berkala', 'Informasi yang wajib diumumkan secara rutin.', [
                'Contoh: profil desa, RPJMDes, RKPDes, APBDes, laporan realisasi anggaran, dan laporan kinerja yang diperbarui secara berkala.',
            ], []],
            [$ppid, 'informasi-serta-merta', 'Informasi Serta Merta', 'Informasi yang harus segera diumumkan.', [
                'Informasi yang dapat mengancam hajat hidup orang banyak, seperti bencana atau gangguan ketertiban, diumumkan segera melalui portal, pengumuman, dan kanal komunikasi warga.',
            ], []],
            [$ppid, 'informasi-setiap-saat', 'Informasi Setiap Saat', 'Informasi yang tersedia kapan pun diminta.', [
                'Contoh: daftar aset desa, peraturan desa, dan prosedur pelayanan. Permintaan dapat diajukan lewat menu Permohonan Informasi.',
            ], []],
            [$ppid, 'informasi-dikecualikan', 'Informasi Dikecualikan', 'Informasi yang tidak dapat dibuka ke publik.', [
                'Informasi pribadi warga (NIK, nomor KK, berkas kependudukan), dokumen yang membahayakan keamanan, dan rahasia jabatan dikecualikan dari akses publik. Sistem ini membatasi akses dokumen internal hanya untuk perangkat desa berwenang.',
            ], []],
            [$ppid, 'permohonan-informasi', 'Permohonan Informasi', 'Cara meminta informasi publik.', [
                'Ajukan permohonan melalui formulir Pengaduan Publik dengan memilih kategori "Permohonan Informasi (PPID)". Anda akan menerima nomor dan kode cek untuk memantau tanggapan.',
            ], ['Sebutkan informasi yang diminta secara jelas', 'Cantumkan kontak yang dapat dihubungi', 'Tanggapan diberikan sesuai batas waktu peraturan']],
            [$ppid, 'keberatan-informasi', 'Keberatan Informasi', 'Cara mengajukan keberatan atas layanan informasi.', [
                'Jika permohonan informasi ditolak atau tidak ditanggapi, ajukan keberatan melalui formulir Pengaduan Publik dengan kategori "Keberatan Informasi (PPID)". Keberatan ditinjau oleh atasan PPID.',
            ], []],

            // ---------- INOVASI ----------
            ['inovasi', 'layanan-surat-online', 'Layanan Surat Online "Otak Desa"', 'Ajukan surat dari rumah, pantau status secara transparan.', [
                'Warga mengajukan surat lewat portal, mengunggah persyaratan, dan menerima nomor permohonan. Status diperbarui real-time oleh petugas: Diajukan, Diverifikasi, Diproses, Disetujui, Selesai.',
            ], []],
            ['inovasi', 'ai-desa', 'AI Desa: Asisten Pengetahuan Desa', 'Tanya dokumen desa, jawaban selalu disertai sumber.', [
                'AI Desa menjawab pertanyaan hanya berdasarkan dokumen yang boleh diakses penanya, menyebut nama dokumen dan halaman, dan menyatakan bila informasi tidak ditemukan.',
            ], []],
            ['inovasi', 'bank-sampah-digital', 'Bank Sampah Digital', 'Pencatatan setoran sampah warga secara digital (contoh inovasi).', [
                'Contoh inovasi: warga menyetor sampah terpilah dan poin tercatat digital untuk dikonversi menjadi manfaat. Data pada halaman ini adalah contoh demo.',
            ], []],
            ['inovasi', 'pasar-wisata-digital', 'Pasar Wisata Go Digital', 'Promosi UMKM pasar wisata melalui kanal digital (contoh inovasi).', [
                'Contoh inovasi: pelaku UMKM pasar wisata dibantu membuat katalog digital dan promosi kegiatan lewat portal desa. Data pada halaman ini adalah contoh demo.',
            ], []],

            // ---------- PENGADUAN ----------
            ['pengaduan', 'daftar-kanal-pengaduan', 'Daftar Kanal Pengaduan', 'Saluran resmi untuk menyampaikan pengaduan.', [
                'Pengaduan dapat disampaikan melalui portal ini, datang langsung ke kantor desa pada jam pelayanan, atau kanal pemerintah yang lebih luas.',
            ], ['Portal desa: menu Pengaduan Publik (nomor ADU + kode cek)', 'Kantor desa: pada jam pelayanan', 'Kanal daerah/nasional: layanan aduan pemerintah daerah dan SP4N-LAPOR!', 'Layanan darurat: hubungi 112']],

            // ---------- ZONA INTEGRITAS ----------
            [$zi, 'anti-korupsi', 'Anti Korupsi', 'Komitmen pencegahan korupsi di lingkungan desa.', [
                'Korupsi adalah penyalahgunaan kewenangan untuk keuntungan pribadi atau kelompok. Pemerintah desa berkomitmen mencegahnya lewat transparansi anggaran (APBDes dipublikasikan), pengadaan yang akuntabel, dan pengawasan oleh BPD serta warga.',
            ], ['Pantau realisasi anggaran pada menu SAKIP dan Statistik Pembangunan', 'Laporkan dugaan penyimpangan lewat Whistle Blowing System']],
            [$zi, 'anti-gratifikasi', 'Anti Gratifikasi', 'Larangan menerima pemberian yang berkaitan dengan jabatan.', [
                'Gratifikasi adalah pemberian dalam arti luas yang berkaitan dengan jabatan. Perangkat desa wajib menolak atau melaporkan pemberian yang dapat memengaruhi keputusan pelayanan.',
            ], ['Tolak pemberian yang berhubungan dengan pelayanan', 'Laporkan bila ditawari atau diminta imbalan', 'Pelayanan administrasi desa tidak dipungut biaya']],
            [$zi, 'benturan-kepentingan', 'Benturan Kepentingan', 'Mencegah kepentingan pribadi memengaruhi keputusan jabatan.', [
                'Benturan kepentingan terjadi ketika kepentingan pribadi memengaruhi keputusan jabatan. Perangkat desa wajib mengungkapkan dan mengundurkan diri dari pengambilan keputusan yang berkaitan dengan dirinya atau keluarganya.',
            ], []],
            [$zi, 'whistle-blowing-system', 'Whistle Blowing System', 'Saluran aman melaporkan dugaan pelanggaran.', [
                'Whistle Blowing System (WBS) memungkinkan warga dan perangkat desa melaporkan dugaan pelanggaran dengan aman. Gunakan menu Pengaduan Publik, pilih kategori "Whistle Blowing System", dan centang opsi anonim bila perlu.',
            ], ['Sertakan waktu, tempat, dan pihak terkait', 'Lampirkan bukti bila ada', 'Laporan whistleblowing otomatis diberi prioritas tinggi']],
            [$zi, 'penyalahgunaan-wewenang', 'Penyalahgunaan Wewenang', 'Batasan wewenang dan mekanisme pengawasan.', [
                'Penyalahgunaan wewenang adalah tindakan melampaui, mencampuradukkan, atau bertindak sewenang-wenang dalam jabatan. Setiap keputusan harus memiliki dasar hukum, prosedur, dan dapat dipertanggungjawabkan; seluruh aktivitas penting sistem ini dicatat dalam audit log.',
            ], []],
        ];
    }
}
