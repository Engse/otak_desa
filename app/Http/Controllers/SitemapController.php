<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\News;
use App\Models\SitePage;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $urls = collect([
            [route('public.home'), null, '1.0'],
            [route('public.berita.index'), null, '0.9'],
            [route('public.knowledge.index'), null, '0.8'],
            [route('public.agenda'), null, '0.6'],
            [route('public.galeri'), null, '0.5'],
            [route('public.layanan.ajukan'), null, '0.7'],
            [route('public.pengaduan.create'), null, '0.7'],
            [route('public.statistik', ['kind' => 'penduduk']), null, '0.6'],
        ]);

        $sakipYears = array_values(array_unique(array_merge(range(2019, 2027), \App\Support\Nav::sakipYears())));
        sort($sakipYears);

        foreach ($sakipYears as $year) {
            $urls->push([route('public.sakip', ['year' => $year]), null, '0.4']);
        }

        foreach (News::published()->villageOnly()->latest('published_at')->limit(500)->get(['slug', 'updated_at']) as $news) {
            $urls->push([route('public.berita.show', $news->slug), $news->updated_at, '0.7']);
        }

        foreach (SitePage::published()->get(['section', 'slug', 'updated_at']) as $page) {
            $urls->push([route('public.page', ['section' => $page->section, 'slug' => $page->slug]), $page->updated_at, '0.5']);
        }

        foreach (Document::public()->limit(500)->get(['slug', 'updated_at']) as $document) {
            $urls->push([route('public.knowledge.show', $document->slug), $document->updated_at, '0.5']);
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as [$loc, $modified, $priority]) {
            $xml .= '  <url><loc>'.e($loc).'</loc>'.($modified ? '<lastmod>'.$modified->toAtomString().'</lastmod>' : '').'<priority>'.$priority.'</priority></url>'."\n";
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $body = "User-agent: *\nAllow: /\nDisallow: /staff\nDisallow: /kades\nDisallow: /api/\n\nSitemap: ".route('sitemap')."\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
