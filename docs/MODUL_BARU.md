# Modul baru (iterasi Oktober 2026)

Semua modul di bawah dibangun **di atas project existing** (Laravel 12 + Blade, tanpa mengganti framework), memakai
komponen, RBAC, audit log, dan disk privat yang sudah ada. **Seluruh data adalah DATA DEMO.**

> ⚠️ Kode modul ini belum pernah dijalankan di PHP (lihat [`STATUS.md`](STATUS.md)). Dokumen ini menjelaskan
> perilaku yang **dirancang** dan diuji oleh test yang ditulis; keabsahan akhirnya menunggu `php artisan test`.

## 1. Database Desa — `/staff/database-desa`

Izin: lihat `resident.view`; tambah `resident.create`; ubah/verifikasi `resident.edit`; arsipkan `resident.delete`;
ekspor `resident.export`; impor `resident.import`; NIK/No. KK utuh `resident.sensitive` (matriks: [`RBAC.md`](RBAC.md)).

| Halaman | URL | Isi |
|---|---|---|
| Ringkasan | `/staff/database-desa` | 10 kartu (penduduk, KK, dusun, RW/RT, lengkap, perlu verifikasi, field kosong, duplikat, diperbarui 7 hari, diarsipkan) — **tiap kartu menautkan ke daftar terfilter**; sebaran wilayah; kelengkapan data; aktivitas dari audit log |
| Data Penduduk | `/staff/database-desa/penduduk` | cari nama/ID demo, filter dusun · RW · RT · jenis kelamin · kelompok umur · status data · kualitas · keberadaan · tanggal ubah, urut, paginasi **di database**, reset, ekspor mengikuti filter |
| Detail | `…/penduduk/{id}` | 8 tab: identitas, keluarga, wilayah, pendidikan & pekerjaan, riwayat pelayanan (via NIK), arsip dokumen, riwayat perubahan (audit), verifikasi |
| Form | `…/penduduk/create`, `…/{id}/edit` | validasi + pesan per field, penanda wajib, isi wilayah otomatis dari KK, peringatan sebelum meninggalkan form |
| Keluarga | `…/keluarga`, `…/keluarga/{id}` | daftar + filter, detail dengan anggota, tambah/ubah KK |
| Kualitas data | `…/kualitas-data` | field wajib kosong, duplikat, RT/RW ≠ KK, KK tanpa kepala, KK tanpa anggota |
| Riwayat | `…/riwayat` | audit log modul penduduk (tanpa IP/user-agent), filter aktivitas |
| Import CSV | `…/import` | unggah → pratinjau (error per baris) → konfirmasi → simpan 1 transaksi → ringkasan |

**Aturan data**
- Pengenal demo `DEMO-PEND-0001` / `DEMO-KK-0001` (diturunkan dari ID baris; tidak bisa bentrok). NIK/No. KK demo diawali `99`.
- Daftar umum **tidak pernah** menampilkan NIK/No. KK utuh (disamarkan `9912********3456`). Detail menampilkan utuh hanya bila `resident.sensitive`, dan itu dicatat (`view_sensitive`). Petugas tanpa izin itu tidak menerima NIK utuh di formulir ubah, dan tidak dapat mengirimnya.
- *Kelengkapan* dihitung dari isian (9 field wajib), terpisah dari *status verifikasi*. Mengubah data mengembalikan status ke "perlu verifikasi".
- Validasi relasi: RT/RW (dan dusun) penduduk harus sama dengan KK-nya; satu KK satu kepala keluarga aktif; kepala keluarga menyinkronkan `families.head_name` dalam transaksi yang sama.
- Pencegahan duplikat: nama (tanpa beda huruf) + tanggal lahir + jenis kelamin yang sama ditolak kecuali dicentang "Tetap simpan".
- Ubah wilayah KK ⇒ wilayah seluruh anggota ikut berubah (1 transaksi). Nama kepala KK diubah lewat data penduduknya.
- **Tidak ada hapus permanen**: penduduk diarsipkan (`is_active=false`, alasan opsional) dan bisa dipulihkan; arsip tidak ikut statistik.
- Ekspor CSV: izin `resident.export`, mengikuti filter, **tanpa NIK/No. KK**, sel berawalan `= + - @` dinetralkan (CSV injection), nama berkas `penduduk-demo-YYYYMMDD-HHMMSS.csv`, dicatat di audit log (jumlah baris + filter).
- Import: hanya **CSV** (koma/titik-koma, UTF-8, ≤ 1 MB, ≤ 1.000 baris). XLSX belum didukung (tidak ada pustaka spreadsheet di dependensi, tidak ada jaringan untuk menambahkannya). Berkas sementara di disk privat, dirujuk token acak di sesi, divalidasi ulang saat konfirmasi. Keluarga dirujuk lewat ID demo KK (bukan No. KK). Contoh berkas: `/staff/database-desa/import/contoh`.

## 2. Sekretariat — surat masuk & keluar — `/staff/sekretariat`

Izin: lihat `mail.view`; catat/ubah/ubah status/ajukan/kirim `mail.manage`; setujui/tolak surat keluar `mail.approve`.

**Surat masuk** (`…/surat-masuk`): kartu ringkasan, tab status dengan jumlah, cari & filter (status, prioritas, tanggal diterima), detail dengan riwayat status dan disposisi terkait, lampiran privat.
Nomor agenda otomatis `SM-<tahun>-0001` (per tahun, indeks unik + ulang bila bentrok). Surat dengan nomor yang sama dari pengirim yang sama ditolak sebagai duplikat.

```
Baru Diterima → Menunggu Disposisi → Diproses → Selesai → Diarsipkan
```
- Semua perubahan status lewat `IncomingLetterWorkflow`: transisi divalidasi di backend, tersimpan (`incoming_letters` + `incoming_letter_logs`), dan masuk audit log. Lompat/mundur ditolak; *Diarsipkan* final.
- Membuat disposisi dari surat (`Buat disposisi`) memakai modul Disposisi existing (relasi morph) dan menggeser surat ke *Diproses* dalam **satu transaksi**. Disposisi untuk surat yang sudah selesai/diarsipkan ditolak, dan membuatnya membutuhkan `mail.manage`.
- *Selesai* **ditolak selama masih ada disposisi terbuka** (Sekretariat/Kades meninjau dulu).
- Surat yang sudah selesai/diarsipkan tidak dapat diubah.
- Pemetaan status master prompt → aplikasi: "Baru diterima" = `new`, "Menunggu disposisi" = `pending_disposition`, "Diproses" = `in_progress`, "Selesai" = `done`, "Diarsipkan" = `archived`. Tahap terpisah "Menunggu verifikasi" tidak dibuat (verifikasi Sekretariat = transisi `new → pending_disposition`); "Draft" hanya ada pada surat keluar.

**Surat keluar** (`…/surat-keluar`): Draft → Menunggu Persetujuan → Disetujui (nomor `SK-<tahun>-0001` diberikan saat disetujui) | Ditolak (alasan wajib ≥ 5 karakter; pembuat memperbaiki & mengajukan lagi). Pengiriman ("Terkirim") hanya setelah disetujui dan hanya sekali. Surat yang diajukan/disetujui terkunci. **Pembuat tidak boleh menyetujui/menolak suratnya sendiri** (kecuali Kepala Desa sebagai penandatangan).

**Lampiran**: PDF/JPG/PNG/DOC/DOCX ≤ 5 MB, disimpan di disk privat dengan nama acak (`letters/incoming|outgoing/…`), diunduh hanya lewat controller ber-`mail.view` + dicatat di audit log. Tidak ada URL publik.

Belum ada: ekspor daftar surat, agenda surat/buku ekspedisi, notulen rapat, SOP, bulk action, lampiran ganda per surat.

## 3. Dashboard per role — `/staff/dashboard`

`DashboardProfile` memilih profil dari jabatan: **sekretariat** (Sekdes, Administrasi, Kaur Umum), **pelayanan** (Pelayanan, Kasi Kesra, Kasi Pemerintahan), **database** (Operator SID), **pembangunan**, **keuangan**, **berita**, **sistem** (Admin), **ppid**, dan *umum* (cadangan). Setiap profil punya KPI, aksi cepat, dan "Tugas saya" (disposisi terbuka milik pengguna) sendiri.
- KPI/aksi punya izin; yang tidak boleh dibuka **tidak ditampilkan dan tidak dihitung**. Tes memastikan **setiap tautan di dashboard dapat dibuka (200) oleh pengguna yang melihatnya**.
- Setiap KPI menautkan ke daftar terfilter (`?status=open`, `?sla=overdue`, `?status=unresolved`, `?quality=duplicate`, …).
- Panel peringatan dokumen & aktivitas AI hanya untuk pemegang `document.view` / `ai.use`.
- **Dashboard Kades** (`/kades/dashboard`): kartu kini dapat diklik seluruhnya dan menuju daftar terfilter; ditambah **Kartu Keluarga** dan **Pelayanan melewati SLA**.
- **SLA** (`ServiceSla`, satu-satunya sumber angka): `submitted_at + letter_types.processing_days` (bawaan 3 hari); "Perlu Perbaikan" tidak menjalankan jam SLA. Dipakai dashboard, filter `?sla=overdue`, dan `InsightService`.

## 3b. Kalender Kegiatan — ubah, jadwal ulang, hapus — `/staff/kantor/kalender`

Izin: `dashboard.view` (semua staf dan Kepala Desa, sama seperti menambah kegiatan) — supaya jadwal bisa disesuaikan siapa pun yang mengetahui perubahannya.

| Aksi | URL | Perilaku |
|---|---|---|
| Daftar bulanan | `GET …/kalender?month=&year=` | tiap kegiatan punya tombol **Ubah** dan **Hapus**; kategori, publik/internal, rentang waktu, penanda "Selesai", dan "Diubah oleh … · waktu"; bulan/tahun dibatasi (1–12, 2000–2100) |
| Ubah | `GET …/kalender/{id}/edit` · `PUT …/kalender/{id}` | form terisi data kegiatan; mengubah *Mulai/Selesai* = menjadwal ulang |
| Hapus | `DELETE …/kalender/{id}` | lewat dialog konfirmasi (pesan menyebut judul + waktu, dan memperingatkan bila kegiatan publik); GET ke URL ini ditolak (405) |

**Aturan**
- Setelah menyimpan, daftar membuka **bulan baru** kegiatan (bukan bulan lama); pesan sukses menyebut jadwal lama → baru.
- Validasi: judul wajib ≤ 255; waktu mulai wajib (tahun 2000–2100); waktu selesai tidak boleh sebelum mulai (pesan jelas); deskripsi ≤ 5.000; kategori ≤ 100; lokasi ≤ 255. Isian lama tetap terisi saat ada error.
- `slug` dan `created_by` **tidak pernah berubah** (tidak bisa ditimpa lewat request); kolom baru `updated_by` diisi pengguna yang mengubah. Menyimpan tanpa perubahan nyata tidak mengubah apa pun dan tidak masuk audit log.
- **Audit log** (`module=kalender`): `create`, `update` (nilai **lama → baru** per field; deskripsi "Menjadwal ulang…" bila waktu berubah), dan `delete` (**salinan** judul, waktu, lokasi, kategori, publik/internal — hapus tidak bisa dibatalkan, tetapi datanya tetap terlacak).
- **Kategori** kini teks bebas dengan saran (bawaan + yang sudah dipakai). Sebelumnya form tambah memakai dropdown (`rapat`, `sosial`, …) yang **tidak cocok** dengan kategori seeder (`Rapat`, `Posyandu`, `Gotong Royong`, …); dropdown yang sama pada form ubah akan menyimpan kategori lama sebagai kosong. Tes memastikan semua kegiatan seeder dapat dibuka dan disimpan ulang tanpa kehilangan data.
- Dampak langsung (dibaca dari database, tanpa cache): Agenda publik warga (kegiatan yang diubah jadi internal atau dihapus hilang dari warga), dashboard Kades ("Agenda Mendatang", dengan tombol ubah pada tiap kegiatan), KPI "Agenda 7 hari ke depan", dan pencarian global (hasil mengarah ke bulan kegiatan itu). Agenda publik tidak lagi mencetak chip kategori/lokasi kosong.
- **Belum ada**: notifikasi ke pembuat/peserta saat jadwal berubah, kegiatan berulang, deteksi bentrok jadwal/lokasi, pemulihan kegiatan terhapus (hanya jejak di audit log).

## 4. Pencarian global (topbar) — `/staff/cari` (JSON)

Debounce 300 ms, state memuat/kosong/gagal, hasil dirender dengan `x-text` (ter-escape). Tiap kelompok hanya dicari bila pengguna berizin: penduduk & keluarga (`resident.view`, tampil ID demo, **tanpa NIK**), dokumen (`document.view` + `visibleToRole`, sama dengan RAG), permohonan layanan, pengaduan, program, berita, surat masuk/keluar (`mail.view`), agenda (semua staf). Minimal 2 karakter; wildcard `%`/`_` diperlakukan sebagai teks; permintaan JSON tanpa login dijawab 401. Kotak pencarian disembunyikan di layar < 640 px (belum ada versi mobile).

## 5. Pengguna & Akses (hanya-baca)

`/staff/pengguna` (`users.manage`): daftar akun staf + jabatan + aktivitas terakhir (dari audit log); tidak pernah menampilkan password/PIN. `/staff/peran-izin` (`roles.manage`): matriks jabatan × izin dibaca dari database. **Belum ada** tambah/ubah/nonaktifkan akun maupun editor izin di UI.

## 6. Navigasi final (sidebar)

Dashboard · Ringkasan Eksekutif (Kades) · **Database Desa** (Ringkasan, Data Penduduk ⟨badge perlu verifikasi⟩, Data Keluarga, + Tambah Penduduk, Kualitas Data, Riwayat Perubahan, Import Data) · Berita & Media · Knowledge Desa · AI Desa · Pelayanan Masyarakat · Arsip Masyarakat · **Sekretariat** (Surat Masuk ⟨badge⟩, + Catat Surat Masuk, Surat Keluar) · Manajemen Kantor (Antrean, Pengaduan, Disposisi Tugas, Kalender Kegiatan) · Monitoring (Ringkasan, Anggaran, Pembangunan, Data Science) · **Pengguna & Akses** (Daftar Pengguna, Peran & Izin) · Audit Log · Notifikasi · Ubah Password/PIN.
Menu tampil sesuai izin; submenu aktif otomatis terbuka. Sesuai aturan master prompt, **menu untuk fitur yang belum ada sengaja tidak ditampilkan** — hierarki A–R pada master prompt hanya sebagian yang terwujud (lihat [`AUDIT_2026-10.md`](AUDIT_2026-10.md), bagian "Belum dikerjakan").

## 7. Komponen UI baru/diperluas

`x-ui.page-header` (breadcrumb + judul + aksi), `x-ui.confirm-form` (dialog konfirmasi + CSRF + method spoofing), `x-ui.sort-link`, `x-ui.stat-card` (seluruh kartu menjadi tautan bila `href`), `status-badge` (status data, surat, prioritas — selalu ada label teks, tidak hanya warna), `x-form.file-upload` (perbaikan `required`). Token warna/tema tetap di `public/css/staff.css` (tema navy/biru/cyan existing).
