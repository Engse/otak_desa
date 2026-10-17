# DESA-KNOWLEDGE — "OTAK DESA"

**Smart Village Information, Knowledge Management, Public Service, Administration, Monitoring & Generative AI Platform**
untuk **Pemerintah Desa Penambangan**, Kecamatan Balongbendo, Kabupaten Sidoarjo, Jawa Timur.

> Struktur informasi & navigasi portal terinspirasi website Kecamatan Balongbendo
> (<https://balongbendo.sidoarjokab.go.id/index-1.php>). Situs ini **bukan** website resmi kecamatan.
> **Semua data (penduduk, NIK, KK, dokumen, anggaran, berita, kontak) adalah DATA DEMO.**

> ⚠️ **Baca [`docs/STATUS.md`](docs/STATUS.md) dulu.** Kode ini ditulis di lingkungan tanpa PHP: apa yang sudah
> diverifikasi (dan yang BELUM, termasuk `php artisan test`) dijelaskan di sana. Langkah pertama yang disarankan
> setelah instalasi adalah `php artisan test`.
>
> **Iterasi Oktober 2026** menambah Database Desa, Sekretariat (surat masuk/keluar), dashboard per role, pencarian global, dan perbaikan keamanan:
> lihat [`docs/MODUL_BARU.md`](docs/MODUL_BARU.md) (cara kerja), [`docs/AUDIT_2026-10.md`](docs/AUDIT_2026-10.md) (temuan, keputusan, **yang belum dikerjakan**), [`docs/RBAC.md`](docs/RBAC.md) (matriks izin).

---

## 1. Fitur

**Portal warga (publik)** — Bahasa Indonesia, responsif, aksesibel
- Beranda 24 seksi: hero, akses cepat, statistik, sambutan, layanan populer, berita, agenda, APBDes, progres pembangunan, pengaduan, dokumen, inovasi, galeri, video, peta, kontak.
- Navigasi 12 menu + dropdown sesuai referensi: Profil, Layanan, PPID (13 halaman), Inovasi Publik, Pengaduan Publik, Data Statistik, Dokumen, Zona Integritas, Data Penduduk, SAKIP (2019–2027), Berita.
- Layanan surat online (nomor `SRT-2026-0001`, unggah persyaratan, cek status dengan **nomor + nomor HP**).
- Pengaduan publik (nomor `ADU-2026-0001` + **kode cek rahasia**, opsi anonim; juga untuk Permohonan/Keberatan Informasi PPID dan Whistle Blowing).
- Dokumen publik (cari, filter, pratinjau, unduh), statistik agregat (11 jenis, grafik), kalender agenda, galeri, pencarian global (kata kunci & **semantik/AI**), AI Desa (tanya jawab bersumber).
- SEO: title/description/canonical/Open Graph/Twitter Card/JSON-LD, `sitemap.xml`, `robots.txt`. Aksesibilitas: skip-link, ARIA, fokus terlihat, widget ukuran huruf & kontras tinggi.

**CMS Berita yang sangat mudah (permintaan Kepala Desa)** — `/staff/berita`
- Editor WYSIWYG (tanpa HTML), foto utama **drag & drop**, **paste/seret gambar** ke editor, Media Library, galeri.
- Otomatis: slug, ringkasan, thumbnail, judul SEO, deskripsi meta, waktu baca, tanggal, penulis. Jadwal tayang. Autosave lokal + pulihkan draft. Pratinjau.
- **✨ Bantu Buat Berita**: isi fakta kegiatan → AI membuat **DRAFT** (judul, lead, isi, ringkasan, caption, SEO, tag, hashtag). **Tidak pernah terbit otomatis.**
- Alur: Operator buat/edit → (Staff review) → **Kepala Desa terbitkan** → Arsip. Isi HTML disanitasi (anti-XSS).

**Knowledge Desa & AI Desa (RAG)**
- Unggah dokumen (PDF/DOCX/TXT/JPG/PNG), kategori, tahun, tag, status, visibilitas (publik/staff/kades), versi, ringkasan, pratinjau, unduh terotorisasi.
- Pipeline: ekstraksi teks (+OCR) → chunk → embedding → retrieval hibrida (BM25 + vektor) → gerbang relevansi → LLM/Mock → jawaban + **sumber (dokumen, tahun, kategori, halaman)**. Bila tidak ada: *"Saya tidak menemukan informasi tersebut pada dokumen yang tersedia."*
- AI tidak membaca dokumen di luar hak akses penanya (cakupan dari sesi server).

**Administrasi & monitoring (staff/Kades)**
- Pelayanan (status: Diajukan, Diverifikasi, Diproses, Perlu Perbaikan, Disetujui, Selesai, Ditolak + notifikasi), antrean, pengaduan, disposisi & tugas, kalender, arsip masyarakat (dummy).
- Program desa, progres pembangunan, APBDes (pendapatan/belanja/pembiayaan), SAKIP.
- Dashboard Kades `/kades/dashboard` dengan **AI Insight dari data terstruktur**; `/staff/data-science` (tren, prakiraan, anomali); tombol **✨ Analisis dengan AI** (berlabel *"Insight AI / bahan pertimbangan"*).
- **Database Desa** `/staff/database-desa` (data demo): penduduk & keluarga dengan cari/filter/urut/paginasi **di database**, detail bertab, form tervalidasi (relasi KK & wilayah, cegah duplikat), arsip/pulihkan, verifikasi, **import CSV** (pratinjau error per baris → konfirmasi → 1 transaksi), **ekspor CSV** mengikuti filter, pemeriksaan kualitas data, riwayat perubahan. Daftar umum **tidak pernah** menampilkan NIK/No. KK utuh.
- **Sekretariat** `/staff/sekretariat`: surat masuk (nomor agenda otomatis, alur status tervalidasi backend, riwayat status, disposisi terhubung, lampiran privat) dan surat keluar (draft → persetujuan → penomoran → pengiriman; pembuat tidak boleh menyetujui suratnya sendiri).
- **Dashboard per role** (`/staff/dashboard`): KPI, aksi cepat, dan "Tugas saya" berbeda untuk tiap jabatan; kartu Kades dapat diklik ke daftar terfilter (termasuk SLA).
- **Kalender Kegiatan**: staf dan Kades dapat **mengubah, menjadwal ulang, dan menghapus** kegiatan (dialog konfirmasi, "diubah oleh", audit log nilai lama → baru); perubahan langsung tampil di Agenda publik, dashboard, dan pencarian.
- **Pencarian global** di topbar (hasil dibatasi izin, tanpa NIK) dan halaman hanya-baca **Pengguna & Peran-Izin**.
- RBAC **27 izin × 13 jabatan** ([matriks](docs/RBAC.md)), **Audit Log**, notifikasi database, API internal.

## 2. Tech stack
Laravel 12 (PHP ≥ 8.2) · Blade · Tailwind (CDN) · Alpine.js · Lucide · Chart.js · Quill 2 · **MySQL/MariaDB (XAMPP) sebagai default**; SQLite dan PostgreSQL juga bisa (kode tidak memakai fitur khusus salah satu database) · Python 3.10+ (opsional: OCR, evaluasi RAG, analitik: pandas, scikit-learn, pypdf, python-docx, Tesseract).

## 3. Kebutuhan
- **PHP 8.2+** (cek: `php -v`). XAMPP harus versi yang membawa PHP 8.2 atau lebih baru.
- Ekstensi PHP (aktifkan di `php.ini`; XAMPP: `C:\xampp\php\php.ini`, hapus tanda `;` di depan barisnya, lalu restart Apache): `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `xml`/`dom`, `zip` (hanya DOCX), `gd` (thumbnail), dan **`pdo_sqlite`** (dipakai `php artisan test`, yang berjalan di SQLite memori).
- Composer 2. Node 18+ hanya bila ingin membangun ulang aset Vite (halaman memakai CDN, lihat §10).
- Database: MySQL 5.7+/MariaDB 10.3+ (bawaan XAMPP) — atau SQLite — atau PostgreSQL 14+ (lihat tabel pilihan di bawah).
- Koneksi internet saat dipakai (Tailwind/Alpine/Lucide/Chart.js/Quill/Google Fonts dimuat dari CDN).
- Opsional: Python 3.10+ (+ Tesseract bila memerlukan OCR PDF pindaian/gambar).

### Pilihan database
| Pilihan | Cocok untuk | Yang perlu dipasang | `.env` |
|---|---|---|---|
| **MySQL/MariaDB (XAMPP)** — *default* | pengguna XAMPP, pengembangan & produksi kecil | tidak ada (sudah ada di XAMPP); buat DB `otak_desa` di phpMyAdmin | `DB_CONNECTION=mysql`, `DB_USERNAME=root`, `DB_PASSWORD=` (kosong bawaan XAMPP) |
| **SQLite** | demo/uji tercepat, satu pengguna | ekstensi `pdo_sqlite`; berkas `database/database.sqlite` kosong | `DB_CONNECTION=sqlite` + **hapus** `DB_HOST/PORT/DATABASE/USERNAME/PASSWORD` |
| **PostgreSQL** | bila instansi sudah memakainya / ingin pgvector kelak | server PostgreSQL 14+ (installer EDB atau Docker), pgAdmin (opsional), ekstensi PHP `pdo_pgsql` + `pgsql`; di Windows folder `bin` PostgreSQL harus ada di `PATH` (butuh `libpq.dll`) | `DB_CONNECTION=pgsql`, `DB_PORT=5432`, `DB_USERNAME=postgres` |

> Tidak ada fitur aplikasi yang **mewajibkan** PostgreSQL. Vektor embedding disimpan sebagai JSON sehingga portabel; pgvector hanya jalur peningkatan opsional (`docs/AI_RAG.md`).

## 4. Instalasi (XAMPP, Windows)

```bat
:: 0) Nyalakan Apache & MySQL di XAMPP Control Panel. Buka http://localhost/phpmyadmin → New → nama: otak_desa
::    (collation utf8mb4_unicode_ci). Pastikan "php -v" menampilkan 8.2+ (tambahkan C:\xampp\php ke PATH bila perlu).

:: 1) Dependensi
composer install

:: 2) Environment
copy .env.example .env
php artisan key:generate
::    (default .env.example sudah MySQL XAMPP: root tanpa password, database otak_desa)

:: 3) Migrasi + akun & data demo, tautan penyimpanan gambar
php artisan migrate:fresh --seed
php artisan storage:link

:: 4) Jalankan
php artisan serve
::    buka http://127.0.0.1:8000
```
Linux/Mac: gunakan `cp .env.example .env`. Untuk SQLite lihat tabel di atas.

> Pernah menjalankan versi lama project ini? Gunakan `migrate:fresh --seed` (skema berubah: enum status layanan, tabel baru).
> Setelah `composer install`, jalankan juga `composer dump-autoload` bila ada pesan *class not found*.

### Pengaturan lain
| Topik | Cara |
|---|---|
| **Berkas privat** | Dokumen, lampiran surat/pengaduan, dan arsip disimpan di `storage/app/private` (disk `local`) — **tidak** bisa diakses lewat URL; unduh lewat controller berotorisasi + audit. Gambar berita/galeri di disk `public`. |
| **AI** | Default `LLM_PROVIDER=mock` (tanpa API key & internet). Untuk LLM nyata: `LLM_PROVIDER=anthropic` atau `openai`, isi `LLM_API_KEY` (+ `LLM_MODEL`, opsional `LLM_BASE_URL`). Bila panggilan gagal otomatis kembali ke Mock. **Jangan** commit API key. |
| **Python (opsional)** | `pip install -r python/requirements.txt`. Atur `PYTHON_BIN=python` di `.env` (Windows). Tanpa Python, PDF/gambar tetap terindeks lewat metadata (judul, kategori, deskripsi); TXT & DOCX tetap diekstrak oleh PHP. |
| **Indeks ulang RAG** | `php artisan desa:reindex` (semua) atau `--document=ID`. Ekspor korpus untuk evaluasi: `php artisan desa:export-corpus`. |
| **pgvector** | Vektor disimpan sebagai JSON (portabel). Lihat `docs/AI_RAG.md` untuk jalur migrasi ke pgvector. |
| **Nomor/kontak desa** | Ubah di `.env` (`PORTAL_ADDRESS`, `PORTAL_PHONE`, …) atau `config/portal.php`. Video: `PORTAL_VIDEO_EMBED_URL`. |

## 5. Akun demo (HANYA untuk pengembangan/demo)
Semua password: **`password`** (PIN 4 digit juga diterima: Kades `8888`, lainnya `1234`).

| Peran | Email | Akses utama |
|---|---|---|
| Kepala Desa | `kades@penambangan.test` | semua izin, dashboard Kades, **menerbitkan berita** |
| Sekretaris Desa | `sekdes@penambangan.test` | semua kecuali menerbitkan/menghapus berita dan mengelola pengguna/peran |
| Admin Sistem | `admin@penambangan.test` | semua kecuali menerbitkan berita, **NIK utuh**, menyetujui surat keluar |
| Staff Pelayanan | `staff@penambangan.test` | pelayanan, pengaduan, arsip, dokumen, **lihat** Database Desa (NIK tersamarkan) |
| Staff Administrasi | `administrasi@penambangan.test` | surat masuk/keluar, dokumen, arsip, tambah/ubah penduduk, review berita, laporan |
| Operator Database | `database@penambangan.test` | Database Desa (tambah/ubah/impor/ekspor, NIK utuh), dokumen |
| Staff Keuangan | `keuangan@penambangan.test` | anggaran & monitoring, dokumen, AI |
| Staff Pembangunan | `pembangunan@penambangan.test` | monitoring, dokumen, data science |
| PPID | `ppid@penambangan.test` | dokumen, pengaduan/permohonan informasi |
| Operator Berita | `berita@penambangan.test` | buat/edit berita & media |

Di `APP_ENV=production` akun & data demo **tidak** dibuat kecuali `SEED_DEMO_DATA=true` (jangan di server publik).
Nomor demo: permohonan `SRT-<tahun>-0001` + HP `081234560001`; pengaduan `ADU-<tahun>-0001` + kode `DEMO01`.

## 6. Pengujian
```bash
php artisan test                      # 309 metode test PHPUnit (156 awal + 153 baru; + data provider), BELUM pernah dijalankan - lihat docs/STATUS.md
php artisan test --filter=DatabaseDesa      # Database Desa (CRUD, filter, import, kualitas, seeder)
php artisan test --filter=Sekretariat       # surat masuk/keluar
php artisan test --filter=KalenderKegiatan  # ubah/jadwal ulang/hapus kegiatan
python3 scripts/static-check.py       # pemeriksa statis tanpa PHP (route, view, import, Blade)
python3 scripts/static-check-models.py
python3 scripts/static-check-views.py # parameter route() & variabel view vs data controller
python3 scripts/php-lint-heuristic.py 'app/**/*.php' 'database/**/*.php' 'routes/*.php' 'tests/**/*.php'   # titik koma/koma hilang (heuristik)
python3 scripts/gen-rbac-doc.py       # regenerasi docs/RBAC.md dari PermissionSeeder
cd python && python3 -m unittest discover -s tests -t .      # 43 test Python (RAG, analitik, OCR)
python3 python/rag_eval.py --strict   # evaluasi kualitas RAG
scripts/demo-check.sh                 # smoke test (server harus jalan); Windows: scripts\demo-check.ps1
```

## 7. Data Science & Generative AI (3 anggota)
| Anggota | Modul | Isi |
|---|---|---|
| **1 — Desa Knowledge AI** | `app/Services/{RagService,EmbeddingService,TextChunker,DocumentIngestionService}`, `python/desa_ai/`, `python/rag_eval.py` | NLP (stemmer Indonesia), embedding, IR, **Precision/Recall/F1/MRR**, abstain & kebocoran akses, ringkasan, sitasi |
| **2 — Desa Service AI** | `ServiceAssistant`, `python/desa_ds/service_analytics.py` | asisten persyaratan layanan, cek kelengkapan berkas, klasifikasi dokumen, **validasi & kualitas data**, klasifikasi jenis surat (TF-IDF + LogReg), segmentasi (KMeans), **analisis privasi (k-anonymity)** |
| **3 — Desa Monitoring AI** | `InsightService`, `DataScienceService`, `python/desa_ds/monitoring_analytics.py` | EDA, KPI (SPI, serapan), tren, **anomali** (z-score atas residual Theil–Sen; konsensus + IsolationForest di Python), **prakiraan** (linear vs Holt, backtest), narasi tren, dashboard bahasa alami |

Hasil evaluasi RAG pada korpus seeder (33 dokumen, 81 chunk; 13 pertanyaan terjawab + 9 di luar cakupan):

| Metode | P@3 | R@3 | F1@3 | MRR | Abstain | Bocor akses |
|---|---|---|---|---|---|---|
| **Hibrida BM25+vektor (dipakai aplikasi)** | 0,795 | 0,867 | **0,794** | 1,0 | **100%** | **0** |
| Baseline TF-IDF | 0,564 | 0,931 | 0,653 | 1,0 | 33% | 0 |

> Angka berasal dari korpus & set pertanyaan **kecil buatan sendiri** — indikatif, bukan klaim akurasi di dunia nyata.
> Klasifikasi jenis surat (akurasi ≈ 0,99) dilatih pada **teks sintetis berpola**; jangan dianggap mewakili teks warga nyata.

## 8. Keamanan (ringkas)
CSRF · validasi input · sanitasi HTML editor (allowlist DOM) · RBAC berbasis izin pada **setiap** route staff · rate limit (login, form publik, AI, API) · hash password/PIN · regenerasi sesi · upload: validasi MIME dari isi berkas, batas ukuran, nama acak, **berkas sensitif privat** · status layanan butuh nomor + HP, status pengaduan butuh nomor + kode cek · Audit Log (login, CRUD, publish, unduh, lihat data sensitif, query AI, akses ditolak) · header keamanan · `.env`/API key tidak ikut ZIP · AI: cakupan dokumen dari sesi, prompt-injection guard pada LLM, tanpa data pribadi di konteks analitik.
Data penduduk: **ID demo** sebagai pengenal di daftar/URL pencarian; NIK/No. KK tersamarkan di semua daftar, utuh hanya untuk izin `resident.sensitive` (tercatat); ekspor tanpa NIK/No. KK + netralisasi rumus CSV; pencarian global tanpa NIK; lampiran surat di disk privat dengan unduh berizin; disposisi hanya dapat diubah penerima/pengirim/Kades; perubahan status surat hanya lewat workflow tervalidasi.

## 9. Struktur proyek
```
app/Contracts            AiProviderInterface
app/Services             Ai/{Mock,LlmApi,Fallback}Provider, Rag*, News*, Media, Insight, DataScience, Search, Statistics, AuditLogger,
                         DataQuality, ResidentImport, IncomingLetterWorkflow, ServiceSla, DashboardProfile, StaffSearch
app/Http/Controllers     Public*, Staff/*, Kades/*, Api/*
app/Support              Text, HtmlSanitizer, Series, Nav, Phone, SeedImage, ResidentOptions, Like, Csv
config/                  ai.php, portal.php, portal_nav.php
database/                migrations (skema), seeders (RBAC + data demo)
resources/views          layouts, components/{warga,staff,ui,form}, warga/*, staff/*, kades/*, errors/*
public/{css,js}          portal.css, staff.css, portal.js, news-editor.js
python/                  desa_ai, desa_ds, extract_text.py, rag_eval.py, tests
tests/                   Feature + Unit (+ fixtures lintas-bahasa)
docs/                    STATUS, DEMO, AI_RAG, MODUL_BARU, AUDIT_2026-10, RBAC
scripts/                 demo-check.{sh,ps1}, static-check*.py, php-lint-heuristic.py, gen-rbac-doc.py
```

## 10. Catatan & troubleshooting
- **UI tanpa gaya / ikon hilang** → perangkat offline (Tailwind CDN, Lucide). Untuk produksi tanpa internet, bundel aset lokal (lihat `docs/STATUS.md` → Batasan).
- **Gambar berita tidak tampil** → jalankan `php artisan storage:link`.
- **`Table 'otak_desa.development_progress' doesn't exist` saat seeding** → migration `…_create_development_progresses_table.php` pernah diubah *setelah* sempat dijalankan (nama berkas memakai "progresses", tabel yang dibuat `development_progress`). `php artisan migrate` biasa tidak mengulang migration yang sudah tercatat, jadi jalankan `php artisan migrate:fresh --seed`. (Eloquent tidak memluralkan kata *progress*, sehingga nama tabel `development_progress` memang benar.)
- **Gambar/unggahan tidak muncul walau `storage:link` sudah dijalankan** → bila `public/storage` berupa *folder biasa* (terjadi saat project di-ZIP dari Windows), hapus folder itu lalu jalankan `php artisan storage:link` lagi. Paket ZIP ini sengaja tidak menyertakan `public/storage`.
- **`could not find driver`** → aktifkan ekstensi PDO yang sesuai di `php.ini` (`pdo_mysql` untuk MySQL XAMPP, `pdo_sqlite`, atau `pdo_pgsql`) lalu restart. Pastikan CLI memakai PHP XAMPP: jalankan `php --ini` dan cek berkas `php.ini` yang dipakai. **`Class "ZipArchive" not found`** → aktifkan ekstensi `zip` (hanya DOCX). Thumbnail butuh `gd` (tanpa itu foto asli dipakai).
- **419 Page Expired** → muat ulang halaman / hapus cookie (sesi disimpan di database).
- **PDF pindaian tidak terbaca** → pasang Python + Tesseract (`PYTHON_BIN`); lalu `php artisan desa:reindex`.
- **`npm run build` gagal di Linux/Mac** → `node_modules` dari paket awal dibuat di Windows; hapus lalu `npm install`. Aset Vite tidak dipakai halaman baru.
- Pesan validasi berbahasa Indonesia (`lang/id`).

## 11. Checklist deployment
`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS, `SESSION_SECURE_COOKIE=true` · **jangan** `SEED_DEMO_DATA` · buat akun asli & ganti semua password/PIN demo · `php artisan migrate --force`, `config:cache`, `route:cache`, `view:cache` · `storage:link` · izin tulis `storage/` & `bootstrap/cache` · worker antrean bila memakai queue · backup database + `storage/app/private` · atur kontak asli (`PORTAL_*`) · ganti konten demo (halaman PPID/Zona Integritas, profil) dengan dokumen resmi · aktifkan HTTPS & HSTS di web server · tinjau Audit Log berkala.

## 12. Lisensi & catatan data
Kode untuk keperluan akademik/pengembangan desa. Berita contoh dan seluruh data bersifat dummy; dua-tiga berita awal bersumber dari publikasi daerah dan diberi atribusi sumber di basis data. Jangan memasukkan data pribadi warga nyata tanpa dasar hukum, persetujuan, dan pengamanan yang memadai.
