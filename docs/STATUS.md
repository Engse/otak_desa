# STATUS VERIFIKASI — baca sebelum memakai

Dokumen ini jujur tentang apa yang **sudah** dan **belum** dibuktikan. Kode dikerjakan di lingkungan
**tanpa PHP, Composer, maupun PostgreSQL** (dan tanpa akses jaringan). Karena itu **aplikasi Laravel belum pernah
dijalankan** oleh pengembang; yang bisa diverifikasi adalah bagian Python, dan struktur kode lewat pemeriksa statis.

## ✅ Sudah diverifikasi (dengan bukti yang bisa Anda ulang)

| Apa | Bukti | Cara mengulang |
|---|---|---|
| Alur RAG, retrieval hibrida, abstain, **tidak bocor lintas hak akses**, metrik P/R/F1/MRR | 43 test Python + laporan `python/reports/rag_eval.json` | `cd python && python3 -m unittest discover -s tests -t .` · `python3 python/rag_eval.py --strict` |
| Ekstraksi PDF digital/PDF pindaian/DOCX/gambar (OCR Tesseract) | test `test_extract_text.py` | (sama) |
| Analitik layanan (validasi, kualitas data, klasifikasi, segmentasi, privasi) & monitoring (KPI, anomali, prakiraan) | test `test_ds_analytics.py` | (sama) |
| Port Python identik dengan PHP (stemmer, stopword, kalimat, embedding, chunker, deret waktu) | fixture `tests/fixtures/shared_cases.json` + test sinkronisasi sumber PHP | `python3 python/tools/make_fixtures.py` |
| Data seeder konsisten: 33 dokumen terbaca dari PHP, total APBDes Rp 2,5 M / 1,75 M (70%) | test sinkronisasi + hitung aritmetika | `python3 python/tools/export_seed_corpus.py` |
| Struktur kode PHP/Blade: kurung seimbang, **135 route (134 ke controller; sisanya route invokable) → method & nama parameter cocok**, semua `route('…')`, `view`, `@extends`, `<x-…>` menunjuk berkas yang ada, direktif Blade seimbang, `use` valid, kelas tanpa import, method model/scope ada | `scripts/static-check.py` → 0 error pada 252 berkas PHP & 103 view (diuji dengan error buatan: terdeteksi) | `python3 scripts/static-check.py` |
| Skema ↔ model ↔ `create()`: 85 pemanggilan, setiap kunci ada di migration **dan** `$fillable` | `scripts/static-check-models.py` → 0 error | `python3 scripts/static-check-models.py` |
| **(baru)** `route('…')` memuat semua parameter wajib URI-nya (termasuk array yang hanya berisi query) dan **setiap `$variabel` yang dipakai view benar-benar dikirim controller** | `scripts/static-check-views.py` → 413 pemanggilan `route()` & 64 view, 0 error; **kode asli ZIP juga 0 error** (tidak ada false positive); 3 jenis bug yang disuntikkan sengaja terdeteksi | `python3 scripts/static-check-views.py` |
| **(baru)** Titik koma / koma hilang antar-baris, titik koma sebelum `}` (heuristik token, **bukan** pengganti `php -l`) | `scripts/php-lint-heuristic.py` → 0 temuan pada seluruh PHP; **0 temuan pada kode asli**; 3/3 kesalahan suntikan terdeteksi | `python3 scripts/php-lint-heuristic.py 'app/**/*.php' 'database/**/*.php' 'routes/*.php' 'tests/**/*.php'` |
| **(baru)** Kelas Tailwind yang dipakai view baru benar-benar dihasilkan (mis. `xl:grid-cols-6`, `sr-only`, `ring-sky-400/30`) | CLI Tailwind mengompilasi `resources/css/app.css` tanpa error (51 KB) | `node node_modules/tailwindcss/lib/cli.js -i resources/css/app.css -o /tmp/out.css` |
| **(baru)** Matriks izin pada dokumentasi identik dengan seeder | dihasilkan dari kode | `python3 scripts/gen-rbac-doc.py` |
| Sintaks skrip demo | `bash -n scripts/demo-check.sh` | — |

## ❌ BELUM diverifikasi (tidak ada runtime PHP di sini)

| Item dari daftar "selesai" | Status |
|---|---|
| `composer install`, `php artisan migrate:fresh --seed`, `route:list`, `config:clear` — termasuk **3 migration baru** (`2026_10_10_100001_add_database_desa_fields`, `…100002_create_letters_tables`, `2026_10_14_100001_add_updated_by_to_village_events_table`) dan seeder baru (`ResidentSeeder` diperkaya, `LetterSeeder`) | **belum dijalankan** |
| `php artisan test` — **309 metode test PHPUnit** (156 dari project awal + **153 baru** untuk Database Desa, import, kualitas data, seeder, dashboard per role, pencarian global, Sekretariat, keamanan disposisi, pengguna & izin, **kalender kegiatan (ubah/hapus)**; data provider menambah eksekusi) — **belum pernah dieksekusi** | **belum dijalankan** — kemungkinan ada kegagalan kecil; urutan pengecekan ada di bawah |
| Server berjalan; render nyata tiap halaman Blade; perilaku JS di browser (Alpine, Quill, Chart.js dari CDN) | **belum diuji** |
| Perilaku di database mana pun — MySQL/MariaDB (XAMPP, default), SQLite, PostgreSQL (migration `enum`/`json`/FK, `LOWER() LIKE`). Pemeriksaan statis hanya memastikan **tidak ada SQL khusus satu DB** (tanpa `ILIKE`, `::`, `RETURNING`, dsb.) | **belum diuji** |
| `npm run build` (Vite) | **gagal di sandbox Linux**: `node_modules` bawaan tidak memuat `@rollup/rollup-linux-x64-gnu` (dipasang dari platform lain) dan tidak ada jaringan. Tidak berdampak pada fitur: layout staf memakai Tailwind CDN + `public/css/staff.css`; kompilasi Tailwind via CLI berhasil (lihat atas). Jalankan `npm install && npm run build` di mesin Anda |
| Unggah gambar nyata, GD thumbnail, ekstensi `zip`/`dom` di PHP Anda | belum diuji |
| Uji beban/performa; uji aksesibilitas otomatis; uji lintas-browser | belum |

**Rekomendasi:** setelah instalasi jalankan `php artisan test`. Jika ada yang gagal, kirimkan keluarannya —
sebagian besar kegagalan yang mungkin muncul adalah salah ketik kecil/asumsi yang tak terjangkau pemeriksa statis.
Lalu jalankan `scripts/demo-check.sh` (atau `.ps1`) dengan server hidup.

## Jika `php artisan test` gagal — periksa dulu (urutan kemungkinan)

Tes baru ditulis tanpa dapat dijalankan. Titik yang paling mungkin meleset karena asumsi tentang runtime, bukan karena logika:

1. **Kolom `date` di SQLite.** Eloquent menyimpan atribut ber-cast `date` sebagai `Y-m-d 00:00:00`. Kode memakai `whereDate()` untuk semua perbandingan tanggal (filter umur/tanggal ubah, deteksi duplikat). Bila ada tes tanggal gagal, cari perbandingan string tanggal yang terlewat.
2. **`UploadedFile::fake()->create('x.pdf', 120, 'application/pdf')` + aturan `mimes:`** (tes lampiran surat). Bila validasi menolak PDF palsu, ganti dengan `createWithContent('x.pdf', "%PDF-1.4\n…")`.
3. **`assertDownload()` / `TestResponse::streamedContent()`** (tes ekspor CSV & unduh lampiran) bergantung pada versi Laravel; ekspor memakai `response()->streamDownload()`.
4. **Tes yang memeriksa log query** (`DashboardRoleTest::test_kpis_without_permission_…`) bergantung pada kutipan identifier driver dan pada sidebar yang tidak menyentuh tabel `residents`/`village_programs` untuk Operator Berita.
5. **Asumsi seeder** pada `DatabaseDesaSeederTest` / `SekretariatLettersTest` (≥100 penduduk, ≥30 KK, 12 surat masuk, 8 surat keluar, urutan seeder: `UserSeeder` sebelum `DemoDataSeeder`).
6. **Aturan `prohibited` & `ConvertEmptyStringsToNull`** pada `ResidentRequest`/`FamilyRequest` (NIK tak boleh dikirim petugas tanpa `resident.sensitive`).
7. **Tes kalender**: perbandingan waktu memakai `equalTo()` pada nilai tersimpan; `test_every_seeded_event_can_be_opened_and_resaved_without_losing_data` mengasumsikan waktu kegiatan seeder berdetik `00` (bila tidak, tes akan melaporkan "waktu mulai bergeser").
8. **Tes filter umur bergantung pada tanggal hari ini** dan dapat goyah tepat pada 29 Februari (selisih `subYears` pada tanggal kabisat).
9. **MySQL/PostgreSQL**: `LIKE … ESCAPE '!'`, `COALESCE(letter_number,'')`, `ORDER BY due_date IS NULL`, `GROUP BY LOWER(name)` dirancang portabel tetapi belum dicoba di keduanya.

Kirimkan keluaran kegagalan bila ada; sebagian besar akan berupa salah ketik kecil atau asumsi runtime di atas.

## Perbaikan pada project awal (hasil audit)
> Iterasi Oktober 2026 (Database Desa, Sekretariat, dashboard per role, pencarian global, perbaikan keamanan disposisi/NIK): lihat [`AUDIT_2026-10.md`](AUDIT_2026-10.md) dan [`MODUL_BARU.md`](MODUL_BARU.md). Daftar di bawah adalah perbaikan iterasi sebelumnya.

- **RBAC dekoratif** → izin ada di database tetapi tidak dipakai; kini middleware `permission:` pada seluruh route staff + Gate-free `User::hasPermission()`; sidebar mengikuti izin.
- **Berkas sensitif di disk publik** (dokumen staff/kades, KTP/KK lampiran surat, arsip warga, lampiran pengaduan) → kini disk privat + unduh berotorisasi + audit.
- **Cek status surat memakai NIK/nomor berurutan** → kini nomor + HP; pengaduan: nomor + kode cek acak (mencegah pengintaian).
- **Bug skema**: `service_notifications.channel='in_app'` tidak ada di enum; percakapan AI `channel='kades'` melanggar enum; status "Perlu Perbaikan" tidak ada → diperbaiki.
- Nomor permohonan/pengaduan rawan duplikat (count+1) → urutan per tahun + unique + retry.
- Login hanya PIN → email + kata sandi (PIN tetap didukung); rate limit; audit; regenerasi sesi.
- AI "RAG" lama hanya pencocokan kata kunci tingkat dokumen → pipeline chunk/embedding/BM25 dengan gerbang relevansi, sitasi halaman, dan filter hak akses.
- Tidak ada audit log, error page, API, sitemap, pesan validasi Indonesia, tes → ditambahkan.
- Zona waktu UTC → `Asia/Jakarta`.

## Batasan yang diketahui
- **Tailwind/Alpine/Lucide/Chart.js/Quill dimuat dari CDN** (perlu internet). Untuk produksi offline, bundel lewat Vite.
- Embedding PHP adalah **hash n-gram lokal** (bukan model neural). Sentence-Transformers belum terintegrasi ke runtime PHP (lihat `docs/AI_RAG.md`).
- Stemmer Indonesia **ringan** (kasus tertentu tidak tepat, mis. "pengaduan" → "gadu"; konsisten antara indeks & pertanyaan).
- PDF/gambar memerlukan Python (+Tesseract) untuk isi teks; tanpa itu hanya metadata yang terindeks.
- Statistik publik: sel kecil (RT/RW) berpotensi mengidentifikasi individu pada desa kecil — lihat analisis k-anonymity di `python/desa_ds/service_analytics.py`.
- Notifikasi ke warga hanya dicatat di aplikasi (kanal `app`); pengiriman WhatsApp/SMS/email belum ada.
- Konten halaman PPID/Zona Integritas/Profil adalah **contoh edukatif** — wajib diganti dokumen resmi.
- Klasifikasi jenis surat & analitik di Python memakai **data sintetis**; metriknya tidak mewakili data warga nyata.
- Pencarian semantik memindai hingga 3.000 chunk per kueri (cukup untuk skala desa; gunakan pgvector/ANN untuk skala besar).
