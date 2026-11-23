# Akun Warga, Sistem Role, dan Email Balasan Desa

Dokumen ini menjelaskan fitur **sign up / login warga**, **sistem role**, **pengaduan anonim**, dan **email balasan desa**
yang ditambahkan ke portal Desa Penambangan. Fitur yang sudah ada (pengaduan & surat tanpa login, cek status dengan
nomor + kode/HP, login staff dengan password/PIN) **tetap berjalan seperti sebelumnya**.

## 1. Ringkasan alur

| Pengguna | Yang bisa dilakukan |
|---|---|
| **Tamu** (tanpa akun) | Sama seperti sebelumnya: kirim pengaduan/surat, cek status dengan nomor + kode cek / nomor HP. **Tidak** ada email balasan (tidak ada alamat tepercaya). |
| **Warga** (`role = warga`) | Daftar (`/daftar`) → verifikasi email → masuk. Pengaduan & surat tertaut ke akun, **balasan desa dikirim ke email terverifikasi** dan tampil di **Akun Saya** (`/akun`). |
| **Staff** (`role = staff`) | Area `/staff` sesuai izin jabatan (RBAC lama tidak berubah). |
| **Kades** (`role = kades`) | Semua izin + `/kades/dashboard`. |

Tombol header: **Daftar** (halaman `/daftar`) dan **Masuk** (modal dengan tab **Warga** / **Perangkat Desa**).
Setelah login: warga melihat menu *Akun Saya*, staff/Kades melihat tombol *Dashboard*.

## 2. Sistem role

* Kolom `users.role` (enum `warga|staff|kades`) sudah ada sejak awal; nilai `warga` = "user biasa". Nama nilai **tidak diganti** agar seluruh kode & tes lama tetap berjalan.
* **Role tidak pernah dibaca dari input.** Pendaftaran men-*hardcode* `warga`; hanya field tervalidasi yang dipakai (bukan `$request->all()`).
* Akses area staff dijaga berlapis:
  1. `staff.auth` → hanya `staff`/`kades`. Akun warga **ditolak** (JSON: 403) dan dicatat di audit log (`denied`/`security`).
  2. `permission:<izin>` → RBAC per jabatan (tidak berubah). `User::hasPermission()` selalu `false` untuk warga.
  3. `role:kades` → khusus `/kades`.
* Jalur login **dipisah**: akun staff tidak bisa masuk lewat login warga, akun warga tidak bisa masuk lewat `/staff-login`.
* Akun warga **tidak pernah** muncul di *Pengguna & Akses* staff, tidak bisa menjadi tujuan disposisi / penerima surat.
* AI Desa: warga dilayani dengan cakupan **publik** (sama seperti tamu).

## 3. Pengaduan anonim & email

* Warga login + **tidak anonim**: nama, nomor HP, dan **email akun** tampil di detail pengaduan staff.
* Warga login + **anonim**: nama, NIK, kontak, **dan email tidak ditampilkan** ke petugas (`Complaint::$reporter_email` selalu `null`; tampilan staff hanya menulis *Pelapor anonim*). Balasan desa tetap dikirim ke email akun pemilik.
* Pesan di layar staff setelah membalas pengaduan anonim **tidak** menyebut "email" sehingga tidak membocorkan ada/tidaknya akun.

> **Batasan yang perlu diketahui.** Agar balasan bisa sampai ke email, pengaduan anonim milik akun tetap menyimpan tautan internal `complaints.user_id`.
> Anonim di sini berarti *anonim terhadap tampilan/pekerjaan petugas*, bukan anonim terhadap administrator database. Pelapor yang butuh anonim penuh
> sebaiknya mengirim **tanpa login** (identitas tidak tersimpan sama sekali, balasan dicek lewat nomor + kode cek). Teks formulir sudah menjelaskan ini.

## 4. Email balasan

| Peristiwa | Email ke warga (hanya bila email **terverifikasi**) |
|---|---|
| Daftar | Email verifikasi (tautan bertanda tangan, 60 menit) |
| Kirim permohonan surat | Konfirmasi `Permohonan Diterima` |
| Staff ubah status surat | `ServiceStatusUpdated` (sudah ada; kini hanya ke email terverifikasi, tautan ke Akun Saya) |
| Staff menanggapi pengaduan | `ComplaintResponded` (isi tanggapan + status) + notifikasi di Akun Saya |
| Lupa kata sandi | Tautan atur ulang (hanya akun warga) |

Kegagalan SMTP **tidak pernah** menggagalkan penyimpanan pengaduan/tanggapan/status (hanya dicatat di `storage/logs`).

### Konfigurasi email (XAMPP / produksi)
Default `.env` memakai `MAIL_MAILER=log` — email **tidak benar-benar terkirim**, isinya ditulis ke `storage/logs/laravel.log`
(termasuk tautan verifikasi, berguna untuk demo). Untuk email sungguhan isi SMTP di `.env` (contoh Mailtrap/Gmail ada di `.env.example`).

Variabel baru:

| Variabel | Default | Fungsi |
|---|---|---|
| `WARGA_REQUIRE_EMAIL_VERIFICATION` | `true` | Balasan hanya ke email terverifikasi. `false` = akun baru otomatis terverifikasi (demo lokal tanpa SMTP). |
| `WARGA_REQUIRE_LOGIN_FOR_LETTERS` | `false` | `true` = permohonan surat wajib login warga. |
| `STAFF_IDLE_TIMEOUT_MINUTES` | `30` | Sesi staff/Kades berakhir otomatis bila tidak aktif (0 = nonaktif). |

## 5. Pengamanan area staff (yang ditambahkan)

* Akun warga ditolak di seluruh `/staff` & `/kades` (+ audit log). Role/`is_active` dibaca ulang dari database di setiap request, jadi pencabutan berlaku seketika.
* **Timeout tidak aktif** sesi staff (default 30 menit).
* **Lockout login ganda**: per IP+email *dan* per email saja (15 percobaan/15 menit) — menahan tebak PIN dari banyak IP.
* **Akun nonaktif** (`users.is_active = false`) langsung dikeluarkan dari semua sesi & tidak bisa login; pesan error sama dengan salah sandi.
* Header `Cache-Control: no-store` untuk `/staff`, `/kades`, `/akun`, halaman login/daftar (tombol Back tidak menampilkan halaman dari cache setelah logout); HSTS saat HTTPS.
* Jejak `last_login_at` / `last_login_ip` + audit log: `register`, `login`, `login_failed`, `login_blocked`, `logout`, `denied`, `email_verified`, `email_changed`, `password_changed`, `password_reset`.
* Warga: rate limit daftar/login/lupa sandi/ganti email, kebijakan sandi (≥8, huruf+angka), *honeypot* anti-bot, ganti email wajib sandi + verifikasi ulang, data warga lain dijawab **404** (bukan 403).
* Data minimal: akun hanya menyimpan nama, email, HP (opsional). **NIK tidak disimpan di akun.**

Yang **belum** ada (saran lanjutan): 2FA untuk staff, CSP ketat, UI admin untuk menonaktifkan akun (kolom `is_active` sudah siap), CAPTCHA.
Untuk produksi HTTPS aktifkan `SESSION_SECURE_COOKIE=true` dan `APP_DEBUG=false`.

## 6. Berkas yang ditambah / diubah

Baru: migrasi `2026_11_22_100001_add_warga_accounts_and_anonymous_flag`, `Warga/{AuthController,AccountController,PasswordResetController,VerificationController}`,
middleware `EnsureWargaAuthenticated`, `EnsureAccountIsActive`, `RequireWargaLogin`, notifikasi `VerifyWargaEmail`, `ResetWargaPassword`, `ComplaintResponded`,
`Support/Mask`, `WargaDemoSeeder`, view `warga/auth/*` & `warga/akun/*`, `tests/Feature/WargaAccountTest.php`.

Diubah: `User`, `Complaint`, `ComplaintController`, `PublicPortalController`, `StaffAuthController`, `StaffAuthMiddleware`, `SecurityHeaders`,
`Staff/Kantor/PengaduanController`, `Staff/PelayananController`, `ServiceStatusUpdated`, `routes/web.php`, `bootstrap/app.php`, `config/portal.php`,
navbar + layout warga, form pengaduan & surat, tampilan staff (detail pengaduan & pelayanan), `ServiceDemoSeeder`, `DatabaseSeeder`, `.env.example`.

## 7. Cara menerapkan

```bash
php artisan migrate                 # menambah users.is_active/last_login_*, complaints.is_anonymous
php artisan db:seed --class=WargaDemoSeeder   # opsional: akun demo.warga@penambangan.test / password
php artisan test --filter=WargaAccountTest    # lalu: php artisan test  (seluruh suite)
```
