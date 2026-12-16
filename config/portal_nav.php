<?php

/*
| Struktur navigasi portal warga (mengikuti menu website referensi + spesifikasi).
| Setiap item: label, dan salah satu dari
|   'route' (+ 'params', 'query')  -> route bernama
|   'page'  => [section, slug]     -> halaman informasi (tabel site_pages)
|   'url'                          -> tautan bebas
| Item dengan 'children' menjadi dropdown.
*/

$page = fn (string $label, string $section, string $slug) => ['label' => $label, 'page' => [$section, $slug]];
$stat = fn (string $label, string $kind) => ['label' => $label, 'route' => 'public.statistik', 'params' => ['kind' => $kind]];
$docs = fn (string $label, ?string $category = null) => ['label' => $label, 'route' => 'public.knowledge.index', 'query' => $category ? ['category' => $category] : []];
$news = fn (string $label, ?string $category = null) => ['label' => $label, 'route' => 'public.berita.index', 'query' => $category ? ['kategori' => $category] : []];

return [
    ['label' => 'HOME', 'route' => 'public.home', 'icon' => 'home'],

    ['label' => 'PROFIL', 'children' => [
        ['label' => 'Visi Misi', 'route' => 'public.profil.visi-misi'],
        ['label' => 'Sejarah Desa', 'route' => 'public.profil.sejarah'],
        ['label' => 'Struktur Pemerintahan Desa', 'route' => 'public.profil.struktur'],
        $page('Kepala Desa', 'profil', 'kepala-desa'),
        $page('Perangkat Desa', 'profil', 'perangkat-desa'),
        $page('Tugas dan Fungsi', 'profil', 'tugas-dan-fungsi'),
        $page('Program Desa', 'profil', 'program-desa'),
        $page('Prestasi Desa', 'profil', 'prestasi-desa'),
        $page('Potensi Desa', 'profil', 'potensi-desa'),
    ]],

    ['label' => 'LAYANAN', 'children' => [
        $page('Layanan Pemerintahan', 'layanan', 'layanan-pemerintahan'),
        $page('Layanan Publik', 'layanan', 'layanan-publik'),
        ['label' => 'Permohonan Surat', 'route' => 'public.layanan.ajukan'],
        ['label' => 'Cek Status Permohonan', 'route' => 'public.layanan.status'],
        $page('Standar Pelayanan', 'layanan', 'standar-pelayanan'),
        $page('FAQ Pelayanan', 'layanan', 'faq-pelayanan'),
    ]],

    ['label' => 'PPID', 'children' => [
        $page('Profil PPID', 'ppid', 'profil-ppid'),
        $page('Visi Misi PPID', 'ppid', 'visi-misi-ppid'),
        $page('Struktur PPID', 'ppid', 'struktur-ppid'),
        $page('SK PPID', 'ppid', 'sk-ppid'),
        $page('Maklumat Pelayanan', 'ppid', 'maklumat-pelayanan'),
        $page('Kebijakan & Regulasi', 'ppid', 'kebijakan-regulasi'),
        $page('Daftar Informasi Publik', 'ppid', 'daftar-informasi-publik'),
        $page('Informasi Berkala', 'ppid', 'informasi-berkala'),
        $page('Informasi Serta Merta', 'ppid', 'informasi-serta-merta'),
        $page('Informasi Setiap Saat', 'ppid', 'informasi-setiap-saat'),
        $page('Informasi Dikecualikan', 'ppid', 'informasi-dikecualikan'),
        $page('Permohonan Informasi', 'ppid', 'permohonan-informasi'),
        $page('Keberatan Informasi', 'ppid', 'keberatan-informasi'),
    ]],

    ['label' => 'INOVASI PUBLIK', 'children' => [
        ['label' => 'Daftar Inovasi', 'route' => 'public.page.section', 'params' => ['section' => 'inovasi']],
    ]],

    ['label' => 'PENGADUAN PUBLIK', 'children' => [
        ['label' => 'Buat Pengaduan', 'route' => 'public.pengaduan.create'],
        ['label' => 'Cek Status Pengaduan', 'route' => 'public.pengaduan.status'],
        $page('Daftar Kanal Pengaduan', 'pengaduan', 'daftar-kanal-pengaduan'),
        $stat('Statistik Pengaduan', 'pengaduan'),
    ]],

    ['label' => 'DATA STATISTIK', 'children' => [
        $stat('Data Penduduk', 'penduduk'),
        $stat('Data Pendidikan', 'pendidikan'),
        $stat('Data Pekerjaan', 'pekerjaan'),
        $stat('Data Umur', 'umur'),
        $stat('Data Gender', 'gender'),
        $stat('Data Per RT/RW', 'rt-rw'),
        $stat('Statistik Pelayanan', 'pelayanan'),
        $stat('Statistik Pengaduan', 'pengaduan'),
        $stat('Statistik Pembangunan', 'pembangunan'),
    ]],

    ['label' => 'DOKUMEN', 'children' => [
        $docs('RPJMDes', 'rpjmdes'),
        $docs('RKPDes', 'rkpdes'),
        $docs('APBDes', 'apbdes'),
        $docs('Peraturan Desa', 'perdes'),
        $docs('SK Desa', 'sk-desa'),
        $docs('SOP', 'sop'),
        $docs('Laporan', 'laporan'),
        $docs('Dokumen Publik'),
    ]],

    ['label' => 'ZONA INTEGRITAS', 'children' => [
        $page('Anti Korupsi', 'zona-integritas', 'anti-korupsi'),
        $page('Anti Gratifikasi', 'zona-integritas', 'anti-gratifikasi'),
        $page('Benturan Kepentingan', 'zona-integritas', 'benturan-kepentingan'),
        $page('Whistle Blowing System', 'zona-integritas', 'whistle-blowing-system'),
        $page('Penyalahgunaan Wewenang', 'zona-integritas', 'penyalahgunaan-wewenang'),
    ]],

    ['label' => 'DATA PENDUDUK', 'children' => [
        $stat('Statistik Penduduk', 'penduduk'),
        $stat('Data Per Wilayah', 'wilayah'),
        $stat('Data Per RT/RW', 'rt-rw'),
        $stat('Grafik Penduduk', 'grafik'),
    ]],

    ['label' => 'SAKIP', 'children' => array_map(
        fn ($year) => ['label' => (string) $year, 'route' => 'public.sakip', 'params' => ['year' => $year]],
        range(2019, 2027)
    )],

    ['label' => 'BERITA', 'children' => [
        $news('Semua Berita'),
        $news('Berita Desa', 'berita'),
        $news('Kegiatan', 'kegiatan'),
        $news('Pengumuman', 'pengumuman'),
        $news('Artikel', 'artikel'),
        ['label' => 'Agenda', 'route' => 'public.agenda'],
        ['label' => 'Galeri Foto', 'route' => 'public.galeri'],
    ]],

    ['label' => 'SMART VILLAGE', 'children' => [
        ['label' => 'Harga Komoditas Desa', 'route' => 'warga.komoditas'],
        ['label' => 'Pertanian & Proyeksi Pangan', 'route' => 'warga.pertanian'],
        ['label' => 'Lingkungan & Bank Sampah', 'route' => 'warga.lingkungan'],
    ]],
];
