<?php

namespace App\Http\Controllers;

use App\Models\SitePage;

/** Halaman informasi (PPID, Zona Integritas, Profil, Layanan, Inovasi, dll.) dari tabel site_pages. */
class PageController extends Controller
{
    public const SECTIONS = [
        'profil' => ['Profil Desa', 'landmark'],
        'layanan' => ['Layanan', 'hand-helping'],
        'ppid' => ['PPID / Informasi Publik', 'shield-check'],
        'inovasi' => ['Inovasi Publik', 'lightbulb'],
        'pengaduan' => ['Pengaduan Publik', 'megaphone'],
        'zona-integritas' => ['Zona Integritas', 'scale'],
    ];

    public function index(string $section)
    {
        abort_unless(isset(self::SECTIONS[$section]), 404);

        return view('warga.page.index', [
            'section' => $section,
            'sectionLabel' => self::SECTIONS[$section][0],
            'sectionIcon' => self::SECTIONS[$section][1],
            'pages' => SitePage::published()->section($section)->orderBy('sort_order')->get(),
        ]);
    }

    public function show(string $section, string $slug)
    {
        abort_unless(isset(self::SECTIONS[$section]), 404);

        $page = SitePage::published()->section($section)->where('slug', $slug)->firstOrFail();

        return view('warga.page.show', [
            'page' => $page,
            'section' => $section,
            'sectionLabel' => self::SECTIONS[$section][0],
            'siblings' => SitePage::published()->section($section)->orderBy('sort_order')->get(['id', 'section', 'slug', 'title']),
        ]);
    }
}
