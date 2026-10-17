# Matriks Peran & Izin (RBAC)

> Dihasilkan otomatis dari `database/seeders/PermissionSeeder.php` oleh `scripts/gen-rbac-doc.py`.
> Jangan disunting manual; ubah seeder lalu jalankan ulang skrip. Kepala Desa memegang seluruh izin (juga secara kode di `User::hasPermission`).

**27 izin × 13 jabatan.** Izin ditegakkan di backend oleh middleware `permission:` pada route; menyembunyikan menu saja tidak cukup.

## Pemetaan nama izin di master prompt → slug yang dipakai

| Master prompt | Slug di aplikasi |
|---|---|
| `residents.view` / `residents.update` | `resident.view` / `resident.edit` |
| `residents.create` / `residents.export` | `resident.create` / `resident.export` |
| (tambahan) impor, arsipkan, NIK utuh | `resident.import`, `resident.delete`, `resident.sensitive` |
| `documents.view` / `upload` / `delete` | `document.view` / `document.upload` / `document.delete` |
| `letters.view/verify/approve/publish` (layanan surat) | `service.manage` |
| `letters.*` (surat masuk/keluar, sekretariat) | `mail.view`, `mail.manage`, `mail.approve` |
| `complaints.view/assign/resolve` | `complaint.manage` |
| `programs.*` / `budgets.*` | `monitoring.manage` (+ `reports.view` untuk baca) |
| `news.create/edit/publish` | sama (`news.create`, `news.edit`, `news.publish`, + `news.review`, `news.delete`) |
| `users.manage` / `roles.manage` | sama (`roles.manage` = lihat role & izin) |
| `audit.view` / `ai.use` / `dashboard.view` | sama |
| `reports.export` | `reports.view` |

Slug lama dipertahankan agar route dan tes existing tidak rusak.

## Modul: dashboard

| Jabatan | `dashboard.view` |
|---|---|
| Kepala Desa | ✅ |
| Admin Sistem | ✅ |
| Sekretaris Desa | ✅ |
| Staff Keuangan (Kaur Keuangan) | ✅ |
| Kaur Umum & Perencanaan | ✅ |
| Kasi Pemerintahan | ✅ |
| Kasi Kesejahteraan & Pelayanan | ✅ |
| Operator Database (SID) | ✅ |
| Staff Pelayanan | ✅ |
| Staff Administrasi | ✅ |
| Staff Pembangunan | ✅ |
| PPID | ✅ |
| Operator Berita | ✅ |

Keterangan izin: `dashboard.view` = Melihat dashboard

## Modul: berita

| Jabatan | `news.create` | `news.edit` | `news.review` | `news.publish` | `news.delete` |
|---|---|---|---|---|---|
| Kepala Desa | ✅ | ✅ | ✅ | ✅ | ✅ |
| Admin Sistem | ✅ | ✅ | ✅ | · | ✅ |
| Sekretaris Desa | ✅ | ✅ | ✅ | · | · |
| Staff Keuangan (Kaur Keuangan) | · | · | · | · | · |
| Kaur Umum & Perencanaan | · | · | ✅ | · | · |
| Kasi Pemerintahan | · | · | · | · | · |
| Kasi Kesejahteraan & Pelayanan | · | · | · | · | · |
| Operator Database (SID) | · | · | · | · | · |
| Staff Pelayanan | · | · | · | · | · |
| Staff Administrasi | · | · | ✅ | · | · |
| Staff Pembangunan | · | · | · | · | · |
| PPID | · | · | · | · | · |
| Operator Berita | ✅ | ✅ | · | · | · |

Keterangan izin: `news.create` = Membuat berita; `news.edit` = Mengedit berita; `news.review` = Mereview berita; `news.publish` = Menerbitkan berita; `news.delete` = Menghapus berita

## Modul: dokumen

| Jabatan | `document.upload` | `document.view` | `document.delete` |
|---|---|---|---|
| Kepala Desa | ✅ | ✅ | ✅ |
| Admin Sistem | ✅ | ✅ | ✅ |
| Sekretaris Desa | ✅ | ✅ | ✅ |
| Staff Keuangan (Kaur Keuangan) | · | ✅ | · |
| Kaur Umum & Perencanaan | ✅ | ✅ | · |
| Kasi Pemerintahan | · | ✅ | · |
| Kasi Kesejahteraan & Pelayanan | · | ✅ | · |
| Operator Database (SID) | ✅ | ✅ | · |
| Staff Pelayanan | · | ✅ | · |
| Staff Administrasi | ✅ | ✅ | · |
| Staff Pembangunan | ✅ | ✅ | · |
| PPID | ✅ | ✅ | ✅ |
| Operator Berita | · | · | · |

Keterangan izin: `document.upload` = Mengunggah dokumen; `document.view` = Melihat dokumen; `document.delete` = Menghapus dokumen

## Modul: penduduk

| Jabatan | `resident.view` | `resident.edit` | `resident.create` | `resident.delete` | `resident.export` | `resident.import` | `resident.sensitive` |
|---|---|---|---|---|---|---|---|
| Kepala Desa | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Admin Sistem | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | · |
| Sekretaris Desa | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Staff Keuangan (Kaur Keuangan) | · | · | · | · | · | · | · |
| Kaur Umum & Perencanaan | · | · | · | · | · | · | · |
| Kasi Pemerintahan | ✅ | ✅ | ✅ | · | ✅ | · | ✅ |
| Kasi Kesejahteraan & Pelayanan | ✅ | ✅ | · | · | · | · | · |
| Operator Database (SID) | ✅ | ✅ | ✅ | · | ✅ | ✅ | ✅ |
| Staff Pelayanan | ✅ | · | · | · | · | · | · |
| Staff Administrasi | ✅ | ✅ | ✅ | · | · | · | · |
| Staff Pembangunan | · | · | · | · | · | · | · |
| PPID | · | · | · | · | · | · | · |
| Operator Berita | · | · | · | · | · | · | · |

Keterangan izin: `resident.view` = Melihat arsip & data penduduk; `resident.edit` = Mengubah data penduduk & keluarga; `resident.create` = Menambah penduduk & keluarga; `resident.delete` = Mengarsipkan data penduduk; `resident.export` = Mengekspor data penduduk; `resident.import` = Mengimpor data penduduk; `resident.sensitive` = Melihat NIK & No. KK lengkap

## Modul: sekretariat

| Jabatan | `mail.view` | `mail.manage` | `mail.approve` |
|---|---|---|---|
| Kepala Desa | ✅ | ✅ | ✅ |
| Admin Sistem | ✅ | ✅ | · |
| Sekretaris Desa | ✅ | ✅ | ✅ |
| Staff Keuangan (Kaur Keuangan) | · | · | · |
| Kaur Umum & Perencanaan | ✅ | ✅ | · |
| Kasi Pemerintahan | ✅ | · | · |
| Kasi Kesejahteraan & Pelayanan | ✅ | · | · |
| Operator Database (SID) | · | · | · |
| Staff Pelayanan | · | · | · |
| Staff Administrasi | ✅ | ✅ | · |
| Staff Pembangunan | · | · | · |
| PPID | · | · | · |
| Operator Berita | · | · | · |

Keterangan izin: `mail.view` = Melihat surat masuk & keluar; `mail.manage` = Mengelola surat masuk & keluar; `mail.approve` = Menyetujui surat keluar

## Modul: pelayanan

| Jabatan | `service.manage` |
|---|---|
| Kepala Desa | ✅ |
| Admin Sistem | ✅ |
| Sekretaris Desa | ✅ |
| Staff Keuangan (Kaur Keuangan) | · |
| Kaur Umum & Perencanaan | · |
| Kasi Pemerintahan | ✅ |
| Kasi Kesejahteraan & Pelayanan | ✅ |
| Operator Database (SID) | · |
| Staff Pelayanan | ✅ |
| Staff Administrasi | · |
| Staff Pembangunan | · |
| PPID | · |
| Operator Berita | · |

Keterangan izin: `service.manage` = Mengelola pelayanan

## Modul: pengaduan

| Jabatan | `complaint.manage` |
|---|---|
| Kepala Desa | ✅ |
| Admin Sistem | ✅ |
| Sekretaris Desa | ✅ |
| Staff Keuangan (Kaur Keuangan) | · |
| Kaur Umum & Perencanaan | · |
| Kasi Pemerintahan | · |
| Kasi Kesejahteraan & Pelayanan | ✅ |
| Operator Database (SID) | · |
| Staff Pelayanan | ✅ |
| Staff Administrasi | · |
| Staff Pembangunan | · |
| PPID | ✅ |
| Operator Berita | · |

Keterangan izin: `complaint.manage` = Mengelola pengaduan

## Modul: monitoring

| Jabatan | `monitoring.manage` |
|---|---|
| Kepala Desa | ✅ |
| Admin Sistem | ✅ |
| Sekretaris Desa | ✅ |
| Staff Keuangan (Kaur Keuangan) | ✅ |
| Kaur Umum & Perencanaan | ✅ |
| Kasi Pemerintahan | · |
| Kasi Kesejahteraan & Pelayanan | · |
| Operator Database (SID) | · |
| Staff Pelayanan | · |
| Staff Administrasi | · |
| Staff Pembangunan | ✅ |
| PPID | · |
| Operator Berita | · |

Keterangan izin: `monitoring.manage` = Mengelola monitoring & anggaran

## Modul: ai

| Jabatan | `ai.use` |
|---|---|
| Kepala Desa | ✅ |
| Admin Sistem | ✅ |
| Sekretaris Desa | ✅ |
| Staff Keuangan (Kaur Keuangan) | ✅ |
| Kaur Umum & Perencanaan | ✅ |
| Kasi Pemerintahan | ✅ |
| Kasi Kesejahteraan & Pelayanan | ✅ |
| Operator Database (SID) | ✅ |
| Staff Pelayanan | ✅ |
| Staff Administrasi | ✅ |
| Staff Pembangunan | ✅ |
| PPID | ✅ |
| Operator Berita | ✅ |

Keterangan izin: `ai.use` = Menggunakan AI Desa

## Modul: laporan

| Jabatan | `reports.view` |
|---|---|
| Kepala Desa | ✅ |
| Admin Sistem | ✅ |
| Sekretaris Desa | ✅ |
| Staff Keuangan (Kaur Keuangan) | ✅ |
| Kaur Umum & Perencanaan | ✅ |
| Kasi Pemerintahan | · |
| Kasi Kesejahteraan & Pelayanan | · |
| Operator Database (SID) | ✅ |
| Staff Pelayanan | · |
| Staff Administrasi | ✅ |
| Staff Pembangunan | ✅ |
| PPID | ✅ |
| Operator Berita | · |

Keterangan izin: `reports.view` = Melihat laporan & analitik

## Modul: sistem

| Jabatan | `audit.view` | `users.manage` | `roles.manage` |
|---|---|---|---|
| Kepala Desa | ✅ | ✅ | ✅ |
| Admin Sistem | ✅ | ✅ | ✅ |
| Sekretaris Desa | ✅ | · | · |
| Staff Keuangan (Kaur Keuangan) | · | · | · |
| Kaur Umum & Perencanaan | · | · | · |
| Kasi Pemerintahan | · | · | · |
| Kasi Kesejahteraan & Pelayanan | · | · | · |
| Operator Database (SID) | · | · | · |
| Staff Pelayanan | · | · | · |
| Staff Administrasi | · | · | · |
| Staff Pembangunan | · | · | · |
| PPID | · | · | · |
| Operator Berita | · | · | · |

Keterangan izin: `audit.view` = Melihat audit log; `users.manage` = Mengelola pengguna; `roles.manage` = Melihat role & izin

