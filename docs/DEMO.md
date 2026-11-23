# Skenario Demo (±15 menit)

Prasyarat: `php artisan migrate:fresh --seed`, `php artisan storage:link`, `php artisan serve` → <http://127.0.0.1:8000>.
Semua data adalah **dummy**. Akun lengkap ada di `README.md` §5 (password `password`).

| # | Langkah | Yang ditunjukkan / hasil yang diharapkan |
|---|---|---|
| 1 | Klik **Masuk** → tab **Perangkat Desa** → `kades@penambangan.test` / `password` | Masuk ke **Ringkasan Eksekutif** (`/kades/dashboard`). Audit log mencatat login. |
| 2 | Perhatikan dashboard | 12 kartu KPI, **AI Insight** dari data: "N pelayanan melewati SLA", "Realisasi program rata-rata …%", "3 program berisiko terlambat", "2 dokumen program belum tersedia", "Pengaduan bidang infrastruktur meningkat…", cincin realisasi APBDes **70%** (Rp 1,75 M / 2,5 M). |
| 3 | **Buat Berita** (tombol di topbar) | Halaman sederhana: judul, kategori, foto utama (drag & drop), editor WYSIWYG, tombol Simpan Draft / Terbitkan. Slug, ringkasan, SEO, waktu baca terisi otomatis. |
| 4 | **✨ Bantu Buat Berita** → isi: *Kegiatan kerja bakti lingkungan RT 02 RW 01*, tanggal, lokasi, peserta *perangkat desa dan warga*, poin penting → **Generate Draft** | AI menyusun draft formal (hanya dari fakta yang Anda isi), caption, tag, hashtag. Banner: "Draft dibuat oleh AI… periksa kembali". **Gunakan Draft** mengisi editor — belum terbit. |
| 5 | Seret foto ke kotak **Foto Utama**; tempel (Ctrl+V) gambar ke editor | Pratinjau foto; gambar masuk **Media Library** (`/staff/media`) dan bisa dipakai ulang. |
| 6 | Klik **Pratinjau**, lalu **Terbitkan** | Modal pratinjau; berita berstatus *Terbit*; notifikasi & audit `publish`. (Coba login `berita@…`: tombolnya **Ajukan untuk Review**, tidak ada Terbitkan.) |
| 7 | Buka tab baru → <http://127.0.0.1:8000> | Berita muncul di **Berita Terbaru**; draft/review/arsip tidak tampil. |
| 8 | Klik berita | Halaman detail: gambar, tag, berita terkait, tombol bagikan, SEO (cek *view-source*: Open Graph, JSON-LD). |
| 9 | **Ajukan Surat** (menu LAYANAN) → Surat Keterangan Domisili, NIK `9900000000000999`, unggah file kecil | Muncul nomor `SRT-<tahun>-0023`. Persyaratan tampil dinamis. |
| 10 | **Pengaduan** → kategori Infrastruktur, isi, kirim (coba juga anonim) | Muncul nomor `ADU-<tahun>-0018` **dan kode cek** rahasia. |
| 11 | **Cek Status** surat: nomor + HP `081234560001` (dummy) · pengaduan: `ADU-<tahun>-0001` + kode `DEMO01` | Timeline status & tanggapan. Coba nomor saja / HP salah → tidak ditemukan (privasi). |
| 12 | Login `staff@penambangan.test` → **Pelayanan** → ubah status ke *Perlu Perbaikan* (catatan wajib) | Riwayat + notifikasi untuk pemohon (lihat Cek Status). Sidebar staff tidak menampilkan menu Berita/Audit (RBAC). |
| 13 | **AI Desa** (`/ai-desa`): "Berapa anggaran pembangunan jalan?" · "Apa target RKPDes tahun 2026?" · "Siapa penanggung jawab pembangunan jalan Dusun A?" · "Apa syarat surat domisili?" | Jawaban **bersumber**: nama dokumen, tahun, kategori, **halaman**, cuplikan. Pertanyaan "Siapa presiden Amerika?" → *"Saya tidak menemukan informasi tersebut pada dokumen yang tersedia."* |
| 14 | Masuk sebagai Kades → AI Desa: "Catatan evaluasi kinerja perangkat desa?" ; lalu tanya hal yang sama sebagai publik | Kades mendapat jawaban (dokumen berlevel *kades*); publik/staff **tidak** (AI mengikuti hak akses). |
| 15 | **Monitoring → Data Science** (`/staff/data-science`) → **✨ Analisis dengan AI** → "Analisis progress pembangunan bulan ini." | Grafik tren + prakiraan 3 bulan, deteksi anomali (mis. lonjakan permohonan), kelengkapan dokumen. Hasil AI: Ringkasan, Temuan, Tren, Potensi masalah, Saran — berlabel **"Insight AI / bahan pertimbangan"**. |

Bonus: **Audit Log** (`/staff/audit-log`) menampilkan seluruh langkah di atas · pencarian global (ikon 🔍) mode *Pencarian AI (semantik)* · `scripts/demo-check.sh` untuk smoke test otomatis.

---

## Skenario tambahan — Database Desa, Sekretariat, dashboard per role (±15 menit)

> Modul ini ditambahkan Oktober 2026 dan **belum pernah dijalankan di PHP**; jalankan `php artisan test` lebih dulu. Semua data adalah data demo.

| # | Langkah | Yang ditunjukkan / hasil yang diharapkan |
|---|---|---|
| 16 | Login `database@penambangan.test` | Dashboard **Operator Database**: penduduk, KK, perlu verifikasi, field kosong, potensi duplikat — **tiap kartu menuju daftar terfilter**. Menu **Database Desa** + badge jumlah data perlu verifikasi |
| 17 | **Database Desa → Ringkasan** | 10 kartu, sebaran per dusun, kelengkapan data (%), aktivitas dari audit log. Klik **Potensi duplikat** → daftar hanya berisi pasangan duplikat seeder |
| 18 | **Data Penduduk**: cari `a`, filter Dusun + Kelompok umur *Lansia*, urut kolom *Umur*, pindah halaman | Hasil berubah di **server** (lihat URL); tabel memakai ID `DEMO-PEND-xxxx`, **tanpa NIK**; "N penduduk ditemukan" |
| 19 | **Ekspor hasil filter** | CSV `penduduk-demo-….csv` hanya berisi baris terfilter, **tanpa NIK/No. KK**; entri `export` muncul di **Riwayat Perubahan** |
| 20 | Buka satu penduduk → tab **Identitas**, **Keluarga**, **Riwayat Perubahan**, **Verifikasi** | NIK utuh tampil (akun ini berizin) dan tercatat `view_sensitive`. Bandingkan: login `staff@penambangan.test` → NIK **tersamarkan** |
| 21 | **Tambah Penduduk** dengan nama + tanggal lahir + jenis kelamin yang sama dengan penduduk lain | Ditolak: "kemungkinan data ganda"; centang **Tetap simpan** untuk melanjutkan. Coba juga RT berbeda dari KK dan dua kepala keluarga |
| 22 | **Import Data** → unduh berkas contoh → ubah satu NIK menjadi 3 digit → unggah | **Pratinjau** menandai baris error beserta alasannya; konfirmasi hanya menyimpan baris valid (1 transaksi); status baru = *perlu verifikasi* |
| 23 | **Kualitas Data** | Field wajib kosong, duplikat, RT/RW ≠ KK, KK tanpa kepala — semua dihitung dari database |
| 24 | Login `administrasi@penambangan.test` → **Sekretariat → Catat Surat Masuk** (isi + lampirkan PDF) | Nomor agenda otomatis `SM-<tahun>-00NN`, status *Baru Diterima*, riwayat status terisi. Coba catat nomor surat yang sama dari pengirim yang sama → ditolak |
| 25 | Buka surat → **Verifikasi & siap disposisi** → **Buat disposisi** (ke staf lain) | Status → *Menunggu Disposisi* → *Diproses* otomatis; disposisi tampil di detail surat. Coba **Tandai selesai** → **ditolak** selama disposisi belum selesai |
| 26 | Login sebagai penerima disposisi → **Disposisi Tugas** → selesai; kembali sebagai Sekdes → **Tandai selesai** → **Arsipkan** | Alur surat hingga arsip; semua langkah ada di riwayat status & audit log. Coba ubah status disposisi orang lain → **403** |
| 27 | **Surat Keluar** (administrasi): buat draft → **Ajukan persetujuan**; login `kades@` → **Setujui** | Nomor `SK-<tahun>-00NN` baru muncul saat disetujui. Coba setujui surat buatan sendiri sebagai `sekdes@` → **tidak boleh**; **Tolak** tanpa alasan → ditolak |
| 28 | Login `kades@` → dashboard | Kartu **Kartu Keluarga** & **Pelayanan melewati SLA**; klik **Pengaduan belum selesai** → daftar sudah terfilter |
| 29 | Ketik di kotak **Cari** (topbar), mis. `Penambangan`, `SM-`, nama penduduk | Hasil dikelompokkan; penduduk berupa ID demo. Login `berita@` → hasil yang tidak berizin **tidak muncul** |
| 30 | Login `admin@` → **Pengguna & Akses → Peran & Izin** | Matriks jabatan × izin dari database (hanya-baca) |
| 31 | Login `sekdes@` (atau `kades@`) → **Manajemen Kantor → Kalender Kegiatan** → klik **Ubah** pada satu kegiatan, geser *Mulai* ke bulan depan, **Simpan perubahan** | Daftar membuka **bulan baru**; pesan "Jadwal … dipindahkan dari … ke …"; baris menampilkan "Diubah oleh …". Kegiatan hilang dari bulan lama |
| 32 | Pada kegiatan publik: ubah judul/lokasi, buka halaman **Agenda** warga di tab lain | Perubahan langsung tampil; hilangkan centang "Tampilkan ke warga" → kegiatan hilang dari Agenda publik |
| 33 | Klik **Hapus** → dialog menyebut judul + waktu (dan peringatan bila publik) → **Ya, hapus** | Kegiatan terhapus; **Audit Log** (`kalender`) menyimpan salinannya. Coba isi *Selesai* sebelum *Mulai* → pesan "Waktu selesai tidak boleh sebelum waktu mulai." |
| 34 | Login `kades@` → dashboard → **Agenda Mendatang** | Ikon pensil pada tiap agenda membuka form ubah; tautan **Kelola** membuka kalender |
