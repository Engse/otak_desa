<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\NewsCategory;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchAndSiteTest extends TestCase
{
    use RefreshDatabase;

    private function news(string $title, string $status = 'published'): News
    {
        return News::create([
            'title' => $title, 'slug' => \Illuminate\Support\Str::slug($title), 'excerpt' => 'Ringkasan '.$title, 'content' => '<p>Isi '.$title.'</p>',
            'category' => 'Lainnya', 'category_id' => NewsCategory::first()?->id, 'status' => $status, 'published_at' => now()->subDay(),
            'village_relevance' => true, 'source_type' => 'internal',
        ]);
    }

    public function test_global_search_finds_published_news_but_not_drafts(): void
    {
        $this->seedBasics();
        $this->news('Gotong Royong Warga');
        $this->news('Gotong Royong Rahasia', 'draft');

        $this->get(route('public.search', ['q' => 'gotong']))->assertOk()->assertSee('Gotong Royong Warga')->assertDontSee('Gotong Royong Rahasia');
    }

    public function test_global_search_finds_services_and_requires_two_characters(): void
    {
        $this->seedBasics();

        $this->get(route('public.search', ['q' => 'domisili']))->assertOk()->assertSee('Domisili');
        $this->get(route('public.search', ['q' => 'a']))->assertOk()->assertSee('0');
    }

    public function test_semantic_search_returns_public_documents_with_page_hits(): void
    {
        $this->seedBasics();
        $this->makeDocument(['title' => 'APBDes 2026'], "=== Halaman 1 ===\nAnggaran pembangunan jalan Dusun A sebesar Rp 350.000.000.");
        $this->makeDocument(['title' => 'Dokumen Internal', 'access_level' => 'staff'], "=== Halaman 1 ===\nAnggaran pembangunan jalan rahasia internal.");

        $this->get(route('public.search', ['q' => 'anggaran jalan', 'mode' => 'ai']))->assertOk()
            ->assertSee('APBDes 2026')->assertSee('hlm. 1')->assertDontSee('Dokumen Internal');
    }

    public function test_search_mode_is_validated(): void
    {
        $this->get(route('public.search', ['q' => 'abc', 'mode' => 'hack']))->assertSessionHasErrors('mode');
    }

    public function test_search_input_is_escaped(): void
    {
        $this->seedBasics();

        $this->get(route('public.search', ['q' => '<script>alert(1)</script>']))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_unknown_page_renders_the_custom_404(): void
    {
        $this->get('/halaman-yang-tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
    }

    public function test_robots_and_sitemap(): void
    {
        $this->seedBasics();
        $news = $this->news('Berita Sitemap');

        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /staff', false)->assertSee('sitemap.xml', false);
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->assertSee(route('public.berita.show', $news->slug), false);
    }
}
