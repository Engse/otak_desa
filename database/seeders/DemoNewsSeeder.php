<?php

namespace Database\Seeders;

use App\Models\MediaFile;
use App\Models\News;
use App\Models\NewsCategory;
use App\Models\NewsTag;
use App\Models\User;
use App\Support\SeedImage;
use App\Support\Text;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Berita DUMMY (bukan berita asli): 15 terbit, 2 draft, 1 menunggu review,
 * 1 arsip - untuk mendemokan alur Draft -> Review -> Terbit -> Arsip.
 * Beranda & situs publik hanya menampilkan yang berstatus "terbit".
 */
class DemoNewsSeeder extends Seeder
{
    public function run(): void
    {
        if (News::where('source_type', 'dummy')->exists()) {
            return;
        }

        $author = User::where('email', 'berita@penambangan.test')->first();
        $kades = User::where('email', 'kades@penambangan.test')->first();
        $categories = NewsCategory::pluck('id', 'slug');

        foreach ($this->items() as $index => $item) {
            $title = $item['title'];
            $imagePath = SeedImage::store('seed/news/'.Str::slug($title).'.svg', $title, $index);

            MediaFile::firstOrCreate(['path' => $imagePath], [
                'disk' => 'public', 'original_name' => basename($imagePath), 'mime_type' => 'image/svg+xml',
                'size' => strlen(SeedImage::svg($title, $index)), 'width' => 1200, 'height' => 750,
                'alt_text' => $title, 'category' => 'berita', 'uploaded_by' => $author?->id,
            ]);

            $html = '<p>'.e($item['lead']).'</p>';
            if (! empty($item['points'])) {
                $html .= '<p>Beberapa poin penting dari kegiatan ini:</p><ul>'.implode('', array_map(fn ($p) => '<li>'.e($p).'</li>', $item['points'])).'</ul>';
            }
            $html .= '<p>'.e($item['closing']).'</p>';
            $plain = Text::plain($html);

            $status = $item['status'] ?? 'published';
            $publishedAt = $status === 'published' || $status === 'archived' ? now()->subDays($item['days'])->setTime(9, 0) : null;

            $news = News::create([
                'title' => $title,
                'slug' => Str::slug($title),
                'excerpt' => Text::excerpt($plain, 200),
                'content' => $html,
                'category' => 'Lainnya',
                'category_id' => $categories[$item['cat']] ?? null,
                'image_path' => $imagePath,
                'thumbnail_path' => $imagePath,
                'image_alt' => 'Ilustrasi: '.$title,
                'status' => $status,
                'published_at' => $publishedAt,
                'published_by' => $status === 'published' ? $kades?->id : null,
                'created_by' => $author?->id,
                'seo_title' => Str::limit($title, 52, '').' | Desa Penambangan',
                'meta_description' => Text::excerpt($plain, 155),
                'read_time' => Text::readTime($plain),
                'views_count' => $status === 'published' ? mt_rand(20, 480) : 0,
                'source_type' => 'dummy',
                'village_relevance' => true,
                'ai_generated' => (bool) ($item['ai'] ?? false),
            ]);

            $tagIds = [];
            foreach ($item['tags'] as $tag) {
                $tagIds[] = NewsTag::firstOrCreate(['slug' => Str::slug($tag)], ['name' => $tag])->id;
            }
            $news->tags()->sync($tagIds);
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function items(): array
    {
        return [
            ['title' => 'Gotong Royong Warga Desa Penambangan', 'cat' => 'kegiatan', 'days' => 2, 'tags' => ['Gotong Royong', 'Lingkungan'],
                'lead' => 'Warga Desa Penambangan bersama perangkat desa menggelar kerja bakti membersihkan lingkungan di RT 02 RW 01. Kegiatan berlangsung pagi hari dan diikuti warga dari berbagai usia.',
                'points' => ['Pembersihan saluran air dan pinggir jalan', 'Pemilahan sampah rumah tangga', 'Penataan taman lingkungan'],
                'closing' => 'Kegiatan gotong royong diharapkan menjadi kebiasaan rutin untuk menjaga kebersihan dan kekompakan warga.'],
            ['title' => 'Musyawarah Desa Tahun 2026', 'cat' => 'pemerintahan', 'days' => 5, 'tags' => ['Musdes', 'Perencanaan'],
                'lead' => 'Pemerintah Desa Penambangan menyelenggarakan Musyawarah Desa untuk membahas rencana kerja dan prioritas pembangunan tahun 2026 bersama BPD, tokoh masyarakat, dan perwakilan warga.',
                'points' => ['Pembahasan prioritas pembangunan infrastruktur', 'Penyerapan aspirasi warga per dusun', 'Penetapan kegiatan dalam RKPDes'],
                'closing' => 'Hasil musyawarah dituangkan dalam berita acara dan dipublikasikan pada menu Dokumen.'],
            ['title' => 'Pelayanan Administrasi Desa Kini Bisa Online', 'cat' => 'pemerintahan', 'days' => 8, 'tags' => ['Pelayanan', 'Digital'],
                'lead' => 'Warga kini dapat mengajukan surat keterangan secara online melalui portal desa. Permohonan memperoleh nomor dan statusnya dapat dipantau kapan saja.',
                'points' => ['Ajukan surat dari rumah', 'Unggah persyaratan (KTP, KK)', 'Pantau status dengan nomor permohonan dan nomor HP'],
                'closing' => 'Warga yang belum terbiasa tetap dapat dilayani langsung di kantor desa pada jam pelayanan.'],
            ['title' => 'Penyaluran Bantuan Sosial Tahap Ketiga', 'cat' => 'sosial', 'days' => 11, 'tags' => ['Bantuan Sosial', 'Kesejahteraan'],
                'lead' => 'Pemerintah Desa Penambangan menyalurkan bantuan sosial tahap ketiga kepada keluarga penerima manfaat yang telah diverifikasi melalui musyawarah dusun.',
                'points' => ['Penyaluran dilakukan di balai desa', 'Penerima membawa identitas dan undangan', 'Pendataan ulang bagi penerima yang belum terdata'],
                'closing' => 'Warga yang merasa layak namun belum terdata dapat mengajukan melalui kepala dusun atau layanan pengaduan.'],
            ['title' => 'Pemeliharaan Jalan Desa Dimulai', 'cat' => 'pembangunan', 'days' => 14, 'tags' => ['Infrastruktur', 'Jalan'],
                'lead' => 'Pemerintah desa memulai pemeliharaan dan pengerasan jalan di beberapa ruas untuk memperlancar mobilitas warga dan hasil pertanian.',
                'points' => ['Pengerasan ruas jalan dusun', 'Perbaikan lubang dan bahu jalan', 'Pemasangan rambu sederhana'],
                'closing' => 'Progres pembangunan dapat dipantau warga pada menu Statistik Pembangunan.'],
            ['title' => 'Posyandu Desa Penambangan Rutin Digelar', 'cat' => 'sosial', 'days' => 17, 'tags' => ['Posyandu', 'Kesehatan'],
                'lead' => 'Kegiatan posyandu balita dan lansia kembali digelar dengan pemeriksaan berat badan, tinggi badan, serta penyuluhan gizi oleh kader dan tenaga kesehatan.',
                'points' => ['Penimbangan dan pengukuran balita', 'Pemberian makanan tambahan', 'Penyuluhan pola makan sehat'],
                'closing' => 'Orang tua diimbau membawa buku KIA pada setiap kegiatan posyandu.'],
            ['title' => 'Pelatihan UMKM Digital untuk Pelaku Usaha Desa', 'cat' => 'ekonomi', 'days' => 20, 'tags' => ['UMKM', 'Pelatihan'],
                'lead' => 'Puluhan pelaku UMKM mengikuti pelatihan pemasaran digital, mulai dari foto produk sederhana hingga penggunaan media sosial untuk berjualan.',
                'points' => ['Teknik foto produk dengan ponsel', 'Pembuatan katalog digital', 'Dasar pencatatan keuangan usaha'],
                'closing' => 'Pelatihan akan dilanjutkan dengan pendampingan bagi peserta yang siap membuka toko daring.'],
            ['title' => 'Kegiatan Karang Taruna: Lomba dan Bakti Sosial', 'cat' => 'kegiatan', 'days' => 24, 'tags' => ['Karang Taruna', 'Pemuda'],
                'lead' => 'Karang Taruna Desa Penambangan menyelenggarakan rangkaian lomba dan bakti sosial untuk mempererat kebersamaan generasi muda.',
                'points' => ['Lomba olahraga tradisional', 'Bakti sosial lingkungan', 'Pengumpulan donasi buku bacaan'],
                'closing' => 'Pemerintah desa mengapresiasi inisiatif pemuda dan siap mendukung kegiatan positif berikutnya.'],
            ['title' => 'Rapat Koordinasi Pemerintah Desa Bulanan', 'cat' => 'pemerintahan', 'days' => 27, 'tags' => ['Rakor', 'Pemerintahan'],
                'lead' => 'Kepala Desa memimpin rapat koordinasi bulanan bersama perangkat desa untuk mengevaluasi pelayanan, progres pembangunan, dan realisasi anggaran.',
                'points' => ['Evaluasi pelayanan dan pengaduan', 'Tinjauan progres program pembangunan', 'Rencana kegiatan bulan berikutnya'],
                'closing' => 'Hasil rapat menjadi dasar penyusunan disposisi tugas kepada masing-masing bidang.'],
            ['title' => 'Peringatan Hari Kemerdekaan di Desa Penambangan', 'cat' => 'budaya', 'days' => 45, 'tags' => ['Kemerdekaan', 'Budaya'],
                'lead' => 'Warga memeriahkan peringatan Hari Kemerdekaan dengan upacara bendera, karnaval, dan berbagai perlombaan yang diikuti semua kalangan.',
                'points' => ['Upacara bendera di lapangan desa', 'Karnaval dan pawai budaya', 'Lomba tradisional anak dan dewasa'],
                'closing' => 'Semangat kemerdekaan diharapkan terus menguatkan gotong royong warga.'],
            ['title' => 'Sosialisasi Portal Desa dan Layanan Online', 'cat' => 'berita', 'days' => 30, 'tags' => ['Sosialisasi', 'Digital'],
                'lead' => 'Pemerintah desa mensosialisasikan portal desa kepada perwakilan RT/RW agar informasi layanan, pengaduan, dan dokumen publik dapat diakses seluruh warga.',
                'points' => ['Cara mengajukan surat online', 'Cara membuat pengaduan dan mengecek statusnya', 'Cara mencari dokumen publik'],
                'closing' => 'Perwakilan RT/RW diminta membantu warga yang belum terbiasa menggunakan layanan digital.'],
            ['title' => 'Pembangunan Drainase RT 03 RW 02 Berjalan', 'cat' => 'pembangunan', 'days' => 33, 'tags' => ['Drainase', 'Infrastruktur'],
                'lead' => 'Pekerjaan drainase di RT 03 RW 02 memasuki tahap pemasangan saluran untuk mengurangi genangan saat musim hujan.',
                'points' => ['Penggalian dan pemasangan saluran', 'Pengawasan oleh tim pelaksana kegiatan', 'Pelibatan tenaga kerja warga setempat'],
                'closing' => 'Warga diharapkan turut menjaga saluran agar tidak tersumbat sampah.'],
            ['title' => 'Penerangan Jalan Umum Selesai Dipasang', 'cat' => 'pembangunan', 'days' => 38, 'tags' => ['PJU', 'Infrastruktur'],
                'lead' => 'Pemasangan penerangan jalan umum di sejumlah titik rawan gelap telah selesai untuk meningkatkan keamanan dan kenyamanan warga.',
                'points' => ['Titik lampu di jalan utama dan gang', 'Pemeliharaan oleh petugas desa', 'Laporan lampu mati lewat kanal pengaduan'],
                'closing' => 'Warga dapat melaporkan lampu yang padam melalui menu Pengaduan Publik.'],
            ['title' => 'Senam Sehat dan Cek Kesehatan Lansia', 'cat' => 'sosial', 'days' => 41, 'tags' => ['Lansia', 'Kesehatan'],
                'lead' => 'Kegiatan senam sehat dan pemeriksaan tekanan darah bagi lansia digelar di balai dusun bersama kader kesehatan.',
                'points' => ['Senam ringan bersama', 'Pemeriksaan tekanan darah', 'Konsultasi gizi sederhana'],
                'closing' => 'Kegiatan dijadwalkan rutin setiap bulan.'],
            ['title' => 'Pengumuman Jadwal Pelayanan Akhir Tahun', 'cat' => 'pengumuman', 'days' => 3, 'tags' => ['Pengumuman', 'Pelayanan'],
                'lead' => 'Kantor Desa Penambangan memberitahukan penyesuaian jam pelayanan menjelang akhir tahun. Warga dianjurkan mengajukan surat lebih awal melalui portal.',
                'points' => ['Pelayanan tetap dibuka pada hari kerja', 'Permohonan online diproses sesuai antrean', 'Informasi lanjutan akan diumumkan di portal'],
                'closing' => 'Terima kasih atas perhatian dan kerja sama seluruh warga.'],

            // Alur workflow: draft, review, arsip
            ['title' => 'Rencana Lomba Kebersihan Antar RT', 'cat' => 'kegiatan', 'days' => 0, 'status' => 'draft', 'tags' => ['Lomba', 'Kebersihan'],
                'lead' => 'Draft: pemerintah desa merencanakan lomba kebersihan antar RT. Rincian penilaian dan jadwal masih disusun.',
                'points' => [], 'closing' => 'Isi berita akan dilengkapi setelah rapat panitia.'],
            ['title' => 'Draft Laporan Realisasi Anggaran Semester I', 'cat' => 'pemerintahan', 'days' => 0, 'status' => 'draft', 'tags' => ['APBDes', 'Transparansi'],
                'lead' => 'Draft ringkasan laporan realisasi anggaran semester I yang akan dipublikasikan setelah diperiksa Sekretaris Desa.',
                'points' => [], 'closing' => 'Angka final menunggu rekonsiliasi Kaur Keuangan.'],
            ['title' => 'Bazar UMKM Akhir Pekan di Balai Desa', 'cat' => 'ekonomi', 'days' => 0, 'status' => 'review', 'tags' => ['Bazar', 'UMKM'], 'ai' => true,
                'lead' => 'Pemerintah Desa Penambangan menggelar bazar UMKM akhir pekan di balai desa. Draft ini dibuat dengan bantuan AI dan menunggu review sebelum terbit.',
                'points' => ['Stan produk makanan dan kerajinan', 'Pojok edukasi pemasaran digital'], 'closing' => 'Menunggu persetujuan untuk diterbitkan.'],
            ['title' => 'Pengumuman Kerja Bakti Bulan Lalu', 'cat' => 'pengumuman', 'days' => 90, 'status' => 'archived', 'tags' => ['Arsip'],
                'lead' => 'Pengumuman ini telah lewat waktu dan diarsipkan sehingga tidak tampil lagi di situs warga.',
                'points' => [], 'closing' => 'Arsip disimpan untuk dokumentasi.'],
        ];
    }
}
