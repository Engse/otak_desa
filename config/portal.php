<?php

/*
| Identitas & kontak portal. Semua nilai kontak di bawah adalah DATA DEMO -
| ganti lewat .env atau langsung di sini sebelum dipakai resmi.
*/

return [
    'name' => 'PEMERINTAH DESA PENAMBANGAN',
    'village' => 'Desa Penambangan',
    'district' => 'Kecamatan Balongbendo',
    'regency' => 'Kabupaten Sidoarjo',
    'province' => 'Jawa Timur',

    'address' => env('PORTAL_ADDRESS', 'Kantor Desa Penambangan, Kec. Balongbendo, Kab. Sidoarjo, Jawa Timur (alamat lengkap: data demo)'),
    'phone' => env('PORTAL_PHONE', '(031) 000-0000 (demo)'),
    'email' => env('PORTAL_EMAIL', 'desa@penambangan.test'),
    'service_hours' => env('PORTAL_SERVICE_HOURS', 'Senin - Jumat, 08.00 - 15.00 WIB'),

    'social' => [
        'facebook' => env('PORTAL_FACEBOOK'),
        'instagram' => env('PORTAL_INSTAGRAM'),
        'youtube' => env('PORTAL_YOUTUBE'),
    ],

    // Peta memakai pencarian nama (tanpa koordinat karangan).
    'map_query' => 'Desa Penambangan, Balongbendo, Sidoarjo, Jawa Timur',

    // Isi dengan URL embed YouTube (https://www.youtube.com/embed/...) bila video desa tersedia.
    'video_embed_url' => env('PORTAL_VIDEO_EMBED_URL'),

    'reference_site' => 'https://balongbendo.sidoarjokab.go.id/index-1.php',

    /*
    | Akun warga & keamanan akses.
    |  - require_email_verification : balasan/notifikasi desa hanya dikirim ke email yang sudah
    |    diverifikasi (mencegah email orang lain dipakai mendaftar). Matikan (false) hanya untuk
    |    demo lokal tanpa SMTP; akun baru lalu langsung dianggap terverifikasi.
    |  - require_login_for_letters  : true = permohonan surat wajib login warga. Default false
    |    (alur tanpa login tetap berjalan seperti sebelumnya).
    |  - staff_idle_timeout         : menit tanpa aktivitas sebelum sesi staff/Kades diakhiri (0 = nonaktif).
    */
    'warga' => [
        'require_email_verification' => filter_var(env('WARGA_REQUIRE_EMAIL_VERIFICATION', true), FILTER_VALIDATE_BOOLEAN),
        'require_login_for_letters' => filter_var(env('WARGA_REQUIRE_LOGIN_FOR_LETTERS', false), FILTER_VALIDATE_BOOLEAN),
    ],
    'staff_idle_timeout' => (int) env('STAFF_IDLE_TIMEOUT_MINUTES', 30),
];
