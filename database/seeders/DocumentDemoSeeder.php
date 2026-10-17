<?php

namespace Database\Seeders;

use App\Contracts\AiProviderInterface;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\DocumentSummary;
use App\Models\User;
use App\Services\DocumentIngestionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * 33 dokumen DUMMY (metadata + isi teks bernomor halaman) yang berjalan
 * melalui pipeline RAG sungguhan: berkas .txt privat -> ekstraksi halaman ->
 * chunk -> embedding. Angka konsisten dengan ProgramBudgetSeeder.
 */
class DocumentDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Document::exists()) {
            return;
        }

        $uploader = User::where('email', 'administrasi@penambangan.test')->value('id') ?? User::value('id');
        $categories = DocumentCategory::pluck('id', 'slug');
        $ingest = app(DocumentIngestionService::class);
        $ai = app(AiProviderInterface::class);
        $summaryTargets = ['apbdes-2026', 'rkpdes-2026', 'rpjmdes-2021-2027', 'laporan-realisasi-apbdes-semester-i-2026', 'dokumentasi-progres-jalan-dusun-a-agustus-2026', 'sop-pelayanan-surat-keterangan-domisili'];

        foreach ($this->documents() as $index => $data) {
            $slug = Str::slug($data['title']);
            $pageText = '';
            foreach ($data['pages'] as $i => $text) {
                $pageText .= '=== Halaman '.($i + 1)." ===\n".$text."\n\n";
            }

            $path = 'documents/seed/'.$slug.'.txt';
            Storage::disk('local')->put($path, trim($pageText));

            $status = $data['status'] ?? 'published';

            $document = Document::create([
                'category_id' => $categories[$data['cat']],
                'title' => $data['title'],
                'slug' => $slug,
                'description' => $data['desc'],
                'file_path' => $path,
                'file_name' => $slug.'.txt',
                'file_type' => 'txt',
                'file_size' => strlen($pageText),
                'period' => $data['period'] ?? 'Tahun '.$data['year'],
                'year' => $data['year'],
                'tags' => $data['tags'],
                'version' => 1,
                'access_level' => $data['access'] ?? 'public',
                'status' => $status,
                'views_count' => $status === 'published' ? mt_rand(5, 220) : 0,
                'uploaded_by' => $uploader,
                'published_at' => $status === 'published' ? now()->subDays(3 + $index * 4) : null,
            ]);

            $ingest->ingest($document);

            if (in_array($slug, $summaryTargets, true)) {
                DocumentSummary::create([
                    'document_id' => $document->id,
                    'summary' => $ai->summarize(implode(' ', $data['pages']), 2),
                    'generated_by' => 'ai',
                    'generated_by_user_id' => $uploader,
                    'model_used' => $ai->model(),
                ]);
            }
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function documents(): array
    {
        return [
            ['cat' => 'rpjmdes', 'title' => 'RPJMDes 2021-2027', 'year' => 2021, 'period' => '2021-2027', 'tags' => ['perencanaan', 'jangka menengah'],
                'desc' => 'Rencana Pembangunan Jangka Menengah Desa Penambangan periode 2021-2027 (dokumen contoh).',
                'pages' => ['RPJMDes Desa Penambangan 2021-2027 memuat visi mewujudkan desa yang mandiri dan sejahtera melalui pelayanan publik yang transparan, pembangunan infrastruktur yang merata, dan pemberdayaan ekonomi warga.', 'Prioritas RPJMDes meliputi peningkatan jalan dan drainase dusun, penguatan UMKM, peningkatan layanan kesehatan dasar (posyandu), serta digitalisasi pelayanan administrasi desa. Target akhir periode: seluruh jalan dusun dalam kondisi baik.']],
            ['cat' => 'rpjmdes', 'title' => 'RPJMDes Perubahan 2024', 'year' => 2024, 'tags' => ['perencanaan', 'perubahan'],
                'desc' => 'Perubahan RPJMDes tahun 2024 untuk menyesuaikan prioritas pembangunan (dokumen contoh).',
                'pages' => ['Perubahan RPJMDes 2024 menambahkan kegiatan pengembangan sistem informasi desa dan bank sampah sebagai prioritas baru berdasarkan hasil musyawarah desa.', 'Anggaran indikatif perubahan disesuaikan dengan Dana Desa dan Alokasi Dana Desa tahun berjalan.']],
            ['cat' => 'rkpdes', 'title' => 'RKPDes 2026', 'year' => 2026, 'tags' => ['rencana kerja', '2026', 'target'],
                'desc' => 'Rencana Kerja Pemerintah Desa Penambangan tahun 2026 beserta target dan penanggung jawab (dokumen contoh).',
                'pages' => ['Target RKPDes 2026: (1) penyelesaian Pembangunan Jalan Dusun A hingga 100 persen pada akhir tahun, (2) pembangunan drainase RT 03 RW 02, (3) dua angkatan Pelatihan UMKM Digital, (4) posyandu balita dan lansia sebanyak 12 kali, (5) penerapan layanan surat online.', 'Penanggung jawab kegiatan: Kaur Umum dan Perencanaan sebagai koordinator perencanaan, Dewi Lestari (Staff Pembangunan) untuk pekerjaan fisik seperti Jalan Dusun A dan drainase, serta Kasi Kesejahteraan dan Pelayanan untuk bidang sosial dan kesehatan.']],
            ['cat' => 'rkpdes', 'title' => 'RKPDes 2025', 'year' => 2025, 'tags' => ['rencana kerja', '2025'],
                'desc' => 'Rencana Kerja Pemerintah Desa tahun 2025 (dokumen contoh).',
                'pages' => ['Target RKPDes 2025: pemasangan penerangan jalan umum, dua kali pelatihan UMKM, dan penyusunan portal informasi desa.', 'Penanggung jawab umum kegiatan tahun 2025 adalah Sekretaris Desa bersama Kaur Umum dan Perencanaan.']],
            ['cat' => 'rkpdes', 'title' => 'RKPDes 2024', 'year' => 2024, 'status' => 'archived', 'tags' => ['rencana kerja', '2024', 'arsip'],
                'desc' => 'RKPDes tahun 2024 (diarsipkan).',
                'pages' => ['Target RKPDes 2024: revitalisasi sarana balai dusun dan program bantuan sosial.']],
            ['cat' => 'apbdes', 'title' => 'APBDes 2026', 'year' => 2026, 'tags' => ['anggaran', 'belanja', 'pendapatan', '2026'],
                'desc' => 'Anggaran Pendapatan dan Belanja Desa Penambangan tahun 2026 (data dummy).',
                'pages' => ['APBDes 2026: total pendapatan Rp 2.500.000.000 yang bersumber dari Dana Desa Rp 1.300.000.000, Alokasi Dana Desa Rp 680.000.000, bagi hasil pajak dan retribusi Rp 210.000.000, pendapatan asli desa Rp 180.000.000, dan bantuan keuangan provinsi Rp 130.000.000. Total belanja Rp 2.500.000.000.', 'Belanja Bidang Pembangunan: anggaran pembangunan jalan Dusun A sebesar Rp 350.000.000; drainase RT 03 RW 02 Rp 120.000.000; rehabilitasi Balai Dusun B Rp 180.000.000; penerangan jalan umum Rp 95.000.000; gapura batas desa Rp 55.000.000; pengerasan jalan usaha tani Rp 210.000.000.']],
            ['cat' => 'apbdes', 'title' => 'APBDes Perubahan 2026', 'year' => 2026, 'status' => 'draft', 'access' => 'staff', 'tags' => ['anggaran', 'perubahan', 'draft'],
                'desc' => 'Rancangan perubahan APBDes 2026 (draft internal).',
                'pages' => ['Rancangan perubahan APBDes 2026 mengusulkan penambahan anggaran pengerasan jalan usaha tani sebesar Rp 40.000.000 yang bersumber dari SiLPA. Dokumen masih dalam pembahasan.']],
            ['cat' => 'apbdes', 'title' => 'APBDes 2025', 'year' => 2025, 'tags' => ['anggaran', '2025'],
                'desc' => 'APBDes tahun 2025 (data dummy).',
                'pages' => ['APBDes 2025: total belanja Rp 2.310.000.000 dengan alokasi penerangan jalan umum Rp 95.000.000 dan pelatihan UMKM Rp 30.000.000.', 'Realisasi belanja tahun 2025 mencapai 94 persen dari anggaran.']],
            ['cat' => 'perdes', 'title' => 'Peraturan Desa tentang APBDes 2026', 'year' => 2026, 'tags' => ['perdes', 'apbdes'],
                'desc' => 'Peraturan Desa penetapan APBDes tahun anggaran 2026 (dokumen contoh).',
                'pages' => ['Peraturan Desa ini menetapkan APBDes tahun anggaran 2026 dengan pendapatan dan belanja masing-masing Rp 2.500.000.000 serta mengatur pelaksanaan dan pertanggungjawabannya.', 'Kepala Desa menetapkan pelaksana kegiatan dan bertanggung jawab atas pelaksanaan APBDes kepada Bupati melalui camat.']],
            ['cat' => 'perdes', 'title' => 'Peraturan Desa tentang Retribusi Pasar Desa', 'year' => 2023, 'tags' => ['perdes', 'retribusi', 'pasar'],
                'desc' => 'Pengaturan retribusi pasar desa (dokumen contoh).',
                'pages' => ['Retribusi pasar desa dipungut dari pedagang sesuai kategori lapak dan digunakan untuk kebersihan, keamanan, serta pemeliharaan pasar.', 'Besaran retribusi ditetapkan dalam lampiran dan ditinjau paling lama setiap dua tahun.']],
            ['cat' => 'perdes', 'title' => 'Peraturan Desa tentang Kerja Sama Antar Desa', 'year' => 2022, 'tags' => ['perdes', 'kerja sama'],
                'desc' => 'Ketentuan kerja sama antar desa (dokumen contoh).',
                'pages' => ['Kerja sama antar desa dapat dilakukan untuk pengelolaan wisata sungai, pasar, dan infrastruktur bersama dengan persetujuan musyawarah desa.']],
            ['cat' => 'perkades', 'title' => 'Peraturan Kepala Desa tentang Pengelolaan Aset Desa', 'year' => 2024, 'access' => 'staff', 'tags' => ['perkades', 'aset'],
                'desc' => 'Tata cara inventarisasi dan pemeliharaan aset desa (internal).',
                'pages' => ['Aset desa dicatat dalam buku inventaris, diperiksa sekurang-kurangnya sekali setahun, dan pemanfaatannya harus mendapat persetujuan Kepala Desa.']],
            ['cat' => 'perkades', 'title' => 'Peraturan Kepala Desa tentang Pedoman Pelayanan Publik', 'year' => 2025, 'tags' => ['perkades', 'pelayanan'],
                'desc' => 'Pedoman standar pelayanan publik desa (dokumen contoh).',
                'pages' => ['Pelayanan publik desa diselenggarakan tanpa pungutan biaya, dengan standar waktu yang diumumkan, dan wajib menyediakan kanal pengaduan.', 'Setiap permohonan surat memperoleh nomor permohonan dan status dapat dipantau pemohon.']],
            ['cat' => 'sk-desa', 'title' => 'SK Kepala Desa tentang Tim Pelaksana Kegiatan 2026', 'year' => 2026, 'tags' => ['sk', 'tpk', '2026'],
                'desc' => 'Penetapan Tim Pelaksana Kegiatan pembangunan tahun 2026 (dokumen contoh).',
                'pages' => ['Menetapkan Tim Pelaksana Kegiatan (TPK) tahun 2026 dengan Dewi Lestari (Staff Pembangunan) sebagai koordinator pelaksanaan pekerjaan fisik, dibantu unsur perangkat desa dan masyarakat.', 'TPK bertanggung jawab melaporkan progres fisik setiap bulan kepada Kepala Desa.']],
            ['cat' => 'sk-desa', 'title' => 'SK Kepala Desa tentang Penetapan PPID', 'year' => 2025, 'tags' => ['sk', 'ppid'],
                'desc' => 'Penetapan Pejabat Pengelola Informasi dan Dokumentasi desa (dokumen contoh).',
                'pages' => ['Menetapkan Sekretaris Desa sebagai PPID Pelaksana dan Kepala Desa sebagai atasan PPID untuk melayani permohonan informasi publik.']],
            ['cat' => 'sk-desa', 'title' => 'SK Kepala Desa tentang Kader Posyandu', 'year' => 2026, 'tags' => ['sk', 'posyandu'],
                'desc' => 'Penetapan kader posyandu (dokumen contoh).',
                'pages' => ['Menetapkan kader posyandu Desa Penambangan yang bertugas dalam penimbangan balita, pencatatan, dan penyuluhan gizi.']],
            ['cat' => 'sop', 'title' => 'SOP Pelayanan Surat Keterangan Domisili', 'year' => 2025, 'tags' => ['sop', 'domisili', 'surat'],
                'desc' => 'Prosedur pelayanan surat keterangan domisili (dokumen contoh).',
                'pages' => ['Langkah pelayanan: pemohon mengajukan permohonan online atau langsung, melampirkan KTP dan KK, petugas memverifikasi berkas, Kepala Desa menandatangani, dan surat diserahkan kepada pemohon.', 'Waktu penyelesaian: 1 hari kerja setelah berkas lengkap. Pelayanan tidak dipungut biaya.']],
            ['cat' => 'sop', 'title' => 'SOP Pengelolaan Pengaduan Masyarakat', 'year' => 2025, 'tags' => ['sop', 'pengaduan'],
                'desc' => 'Alur penerimaan dan penanganan pengaduan (dokumen contoh).',
                'pages' => ['Pengaduan diterima melalui portal atau kantor desa, dicatat dengan nomor ADU, didisposisikan kepada petugas, ditindaklanjuti dengan tenggat, dan dijawab kepada pelapor.', 'Pengaduan whistleblowing diberi prioritas tinggi dan identitas pelapor dijaga kerahasiaannya.']],
            ['cat' => 'sop', 'title' => 'SOP Permohonan Informasi Publik', 'year' => 2025, 'tags' => ['sop', 'ppid'],
                'desc' => 'Prosedur permohonan informasi publik (dokumen contoh).',
                'pages' => ['Pemohon mengisi formulir permohonan informasi, PPID mencatat dan menanggapi sesuai batas waktu, dan informasi dikecualikan dijelaskan alasan penolakannya.']],
            ['cat' => 'laporan', 'title' => 'Laporan Realisasi APBDes Semester I 2026', 'year' => 2026, 'tags' => ['laporan', 'realisasi', 'semester I'],
                'desc' => 'Laporan realisasi anggaran semester I tahun 2026 (data dummy).',
                'pages' => ['Realisasi belanja hingga akhir semester I mencapai 70 persen atau Rp 1.750.000.000 dari total anggaran Rp 2.500.000.000. Realisasi pembangunan jalan Dusun A mencapai Rp 252.000.000 (72 persen).', 'Serapan rendah terjadi pada rehabilitasi Balai Dusun B dan bank sampah desa; tindak lanjut disusun dalam rapat koordinasi.']],
            ['cat' => 'laporan', 'title' => 'Laporan Pertanggungjawaban Realisasi APBDes 2025', 'year' => 2025, 'tags' => ['laporan', 'lpj', '2025'],
                'desc' => 'LPJ realisasi APBDes tahun 2025 (dokumen contoh).',
                'pages' => ['Realisasi belanja APBDes 2025 sebesar 94 persen dari anggaran, dengan sisa lebih perhitungan anggaran Rp 150.000.000 yang dibawa ke tahun 2026.']],
            ['cat' => 'laporan', 'title' => 'Laporan Kinerja Pemerintah Desa 2025', 'year' => 2025, 'tags' => ['laporan', 'kinerja', 'sakip'],
                'desc' => 'Laporan kinerja instansi pemerintah desa tahun 2025 (dokumen contoh).',
                'pages' => ['Capaian kinerja tahun 2025: penerangan jalan umum terpasang, pelatihan UMKM terlaksana dua kali, dan layanan surat kini dapat diajukan online. Capaian kinerja keseluruhan 94 persen dari target.']],
            ['cat' => 'proposal', 'title' => 'Proposal Bantuan Alat UMKM', 'year' => 2026, 'access' => 'staff', 'tags' => ['proposal', 'umkm'],
                'desc' => 'Proposal pengadaan alat bagi kelompok UMKM (internal).',
                'pages' => ['Proposal mengajukan bantuan peralatan produksi bagi tiga kelompok UMKM makanan dengan nilai usulan Rp 35.000.000.']],
            ['cat' => 'proposal', 'title' => 'Proposal Rehabilitasi Balai Dusun B', 'year' => 2026, 'access' => 'staff', 'tags' => ['proposal', 'balai dusun'],
                'desc' => 'Proposal rehabilitasi Balai Dusun B (internal).',
                'pages' => ['Proposal rehabilitasi Balai Dusun B meliputi perbaikan atap, lantai, dan sanitasi dengan anggaran Rp 180.000.000. RAB revisi menunggu pengesahan.']],
            ['cat' => 'notulen', 'title' => 'Notulen Musyawarah Desa Penyusunan RKPDes 2026', 'year' => 2026, 'tags' => ['notulen', 'musdes', 'rkpdes'],
                'desc' => 'Notulen musyawarah desa penyusunan RKPDes 2026 (dokumen contoh).',
                'pages' => ['Musyawarah desa menyepakati prioritas 2026: pembangunan jalan Dusun A, drainase RT 03 RW 02, pelatihan UMKM digital, dan layanan surat online. Peserta terdiri dari BPD, perangkat desa, dan perwakilan warga.', 'Warga Dusun A mengusulkan agar pembangunan jalan diprioritaskan sebelum musim hujan. Usulan diterima dan dimasukkan ke RKPDes.']],
            ['cat' => 'notulen', 'title' => 'Notulen Rapat Koordinasi Pemerintah Desa Agustus 2026', 'year' => 2026, 'access' => 'staff', 'tags' => ['notulen', 'rakor'],
                'desc' => 'Notulen rapat koordinasi bulanan (internal).',
                'pages' => ['Rapat mengevaluasi progres pembangunan: Jalan Dusun A 72 persen, drainase RT 03 RW 02 55 persen. Kepala Desa meminta laporan RAB revisi Balai Dusun B paling lambat dua pekan.']],
            ['cat' => 'dokumentasi-pembangunan', 'title' => 'Dokumentasi Progres Jalan Dusun A Agustus 2026', 'year' => 2026, 'tags' => ['jalan', 'dusun a', 'progres', 'dokumentasi'],
                'desc' => 'Dokumentasi progres pembangunan jalan Dusun A bulan Agustus 2026 (data dummy).',
                'pages' => ['Progres fisik pembangunan jalan Dusun A mencapai 72 persen. Penanggung jawab kegiatan: Dewi Lestari (Staff Pembangunan) selaku koordinator Tim Pelaksana Kegiatan.', 'Realisasi anggaran Rp 252.000.000 dari Rp 350.000.000. Kendala: cuaca hujan menunda pengecoran satu pekan; target selesai sesuai jadwal RKPDes 2026.']],
            ['cat' => 'dokumentasi-pembangunan', 'title' => 'Dokumentasi Progres Drainase RT 03 RW 02', 'year' => 2026, 'tags' => ['drainase', 'progres'],
                'desc' => 'Dokumentasi progres drainase RT 03 RW 02 (data dummy).',
                'pages' => ['Pemasangan saluran drainase RT 03 RW 02 mencapai 55 persen dengan realisasi Rp 66.000.000 dari Rp 120.000.000. Pekerjaan dikoordinasikan oleh Staff Pembangunan.']],
            ['cat' => 'dokumentasi-pembangunan', 'title' => 'Berita Acara Serah Terima Penerangan Jalan Umum', 'year' => 2026, 'tags' => ['pju', 'berita acara'],
                'desc' => 'Berita acara serah terima PJU (dokumen contoh).',
                'pages' => ['Pekerjaan pemasangan penerangan jalan umum senilai Rp 95.000.000 dinyatakan selesai 100 persen dan diserahterimakan kepada pemerintah desa.']],
            ['cat' => 'laporan', 'title' => 'Laporan Kegiatan Posyandu Triwulan III 2026', 'year' => 2026, 'tags' => ['posyandu', 'kesehatan', 'laporan'],
                'desc' => 'Laporan kegiatan posyandu triwulan III (data dummy).',
                'pages' => ['Selama triwulan III posyandu digelar sesuai jadwal di tiga dusun dengan penimbangan balita, pemberian makanan tambahan, dan penyuluhan gizi. Realisasi anggaran program Rp 39.000.000 dari Rp 60.000.000.']],
            ['cat' => 'administrasi', 'title' => 'Surat Edaran Kerja Bakti Lingkungan', 'year' => 2026, 'tags' => ['surat edaran', 'kerja bakti'],
                'desc' => 'Surat edaran ajakan kerja bakti lingkungan (dokumen contoh).',
                'pages' => ['Surat edaran mengajak seluruh warga mengikuti kerja bakti membersihkan lingkungan setiap RT sesuai jadwal yang ditetapkan ketua RT.']],
            ['cat' => 'administrasi', 'title' => 'Daftar Inventaris Aset Desa 2026', 'year' => 2026, 'access' => 'staff', 'tags' => ['aset', 'inventaris'],
                'desc' => 'Daftar inventaris aset desa (internal).',
                'pages' => ['Inventaris aset desa mencakup tanah kas desa, gedung balai desa, balai dusun, peralatan kantor, dan kendaraan operasional beserta kondisinya.']],
            ['cat' => 'administrasi', 'title' => 'Catatan Evaluasi Kinerja Perangkat Desa', 'year' => 2026, 'access' => 'kades', 'tags' => ['evaluasi', 'internal', 'rahasia'],
                'desc' => 'Catatan evaluasi kinerja perangkat desa - hanya Kepala Desa.',
                'pages' => ['Catatan internal Kepala Desa mengenai evaluasi kinerja perangkat desa semester I. Dokumen ini bersifat terbatas dan tidak untuk publik maupun staff.']],
        ];
    }
}
