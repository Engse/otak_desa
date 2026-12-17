<?php

namespace Tests\Feature;

use App\Models\ApbdesItem;
use App\Models\Complaint;
use App\Models\Document;
use App\Models\LetterRequest;
use App\Models\News;
use App\Models\Resident;
use App\Models\VillageEvent;
use App\Models\VillageProgram;
use App\Services\StatisticsService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Menjalankan DatabaseSeeder lengkap lalu "smoke test" seluruh halaman penting.
 * Ini juga memverifikasi target data demo dari spesifikasi.
 */
class SeededSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeders_meet_the_minimum_demo_data_targets(): void
    {
        $this->assertGreaterThanOrEqual(15, News::published()->count());
        $this->assertGreaterThanOrEqual(1, News::where('status', 'draft')->count());
        $this->assertGreaterThanOrEqual(1, News::where('status', 'review')->count());
        $this->assertGreaterThanOrEqual(1, News::where('status', 'archived')->count());
        $this->assertGreaterThanOrEqual(10, VillageEvent::count());
        $this->assertGreaterThanOrEqual(15, Complaint::count());
        $this->assertGreaterThanOrEqual(20, LetterRequest::count());
        $this->assertGreaterThanOrEqual(100, Resident::count());
        $this->assertGreaterThanOrEqual(10, VillageProgram::count());
        $this->assertGreaterThanOrEqual(30, Document::count());
        $this->assertGreaterThanOrEqual(15, ApbdesItem::count());
    }

    public function test_demo_budget_matches_the_specification_example(): void
    {
        $budget = app(StatisticsService::class)->budgetSummary();

        $this->assertEquals(2_500_000_000, $budget['planned']);
        $this->assertEquals(1_750_000_000, $budget['realized']);
        $this->assertEquals(70.0, $budget['percent']);
    }

    public function test_demo_data_uses_obviously_fake_identifiers(): void
    {
        foreach (Resident::pluck('nik') as $nik) {
            $this->assertSame(16, strlen($nik));
            $this->assertStringStartsWith('99', $nik);
        }
    }

    public function test_homepage_shows_only_published_news(): void
    {
        $response = $this->get('/')->assertOk()->assertSee('Desa Penambangan');

        foreach (News::whereIn('status', ['draft', 'review', 'archived'])->get() as $hidden) {
            $response->assertDontSee($hidden->title);
        }
    }

    public function test_all_public_pages_render(): void
    {
        $urls = [
            '/', '/berita', '/dokumen', '/layanan', '/layanan/ajukan', '/layanan/status', '/pengaduan', '/pengaduan/status',
            '/agenda', '/galeri', '/ai-desa', '/cari?q=jalan', '/cari?q=jalan&mode=ai',
            '/profil/visi-misi', '/profil/sejarah', '/profil/struktur', '/halaman/inovasi', '/sitemap.xml', '/robots.txt',
        ];

        foreach (array_keys(StatisticsService::KINDS) as $kind) {
            $urls[] = '/statistik/'.$kind;
        }
        foreach (range(2019, 2027) as $year) {
            $urls[] = '/sakip/'.$year;
        }
        foreach (\App\Models\SitePage::all() as $page) {
            $urls[] = '/halaman/'.$page->section.'/'.$page->slug;
        }
        foreach (News::published()->limit(5)->get() as $news) {
            $urls[] = '/berita/'.$news->slug;
        }
        foreach (Document::public()->limit(5)->get() as $document) {
            $urls[] = '/dokumen/'.$document->slug;
        }

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }

        // Alamat lama hanya mengarahkan ke halaman statistik (yang sudah ikut diuji di atas).
        $this->get('/data-penduduk')->assertRedirect('/statistik/penduduk');
    }

    public function test_every_navigation_link_resolves(): void
    {
        $visit = function (array $items) use (&$visit): void {
            foreach ($items as $item) {
                if (! empty($item['children'])) {
                    $visit($item['children']);

                    continue;
                }

                $this->get(\App\Support\Nav::url($item))->assertOk();
            }
        };

        $visit(config('portal_nav'));
        $visit(\App\Support\Nav::items());
    }

    public function test_navbar_lists_all_ten_single_row_menus_and_grouped_submenus(): void
    {
        $html = $this->get('/')->getContent();

        $topLabels = array_column(\App\Support\Nav::items(), 'label');
        $this->assertSame([
            'HOME', 'PROFIL', 'LAYANAN', 'PPID', 'INOVASI PUBLIK',
            'PENGADUAN PUBLIK', 'DATA STATISTIK', 'DOKUMEN', 'ZONA INTEGRITAS', 'BERITA',
            'SMART VILLAGE',
        ], $topLabels);

        foreach ($topLabels as $menu) {
            $this->assertStringContainsString($menu, $html);
        }

        $this->assertStringNotContainsString('DATA PENDUDUK', $html);
        $this->assertStringContainsString('flex-nowrap', $html);
        $this->assertStringContainsString('whitespace-nowrap', $html);
        $this->assertStringContainsString('SAKIP', $html);
        $this->assertStringContainsString(route('public.sakip', ['year' => 2026]), $html);
        $this->assertStringContainsString('Data Per Wilayah (Dusun)', $html);
        $this->assertStringContainsString('Grafik Penduduk', $html);
    }

    public function test_sakip_years_fall_back_when_empty_and_read_dynamically_from_database(): void
    {
        \App\Models\SakipReport::query()->delete();
        Document::query()->delete();

        $this->assertSame([2026, 2025, 2024, 2023], \App\Support\Nav::sakipYears());

        \App\Models\SakipReport::create([
            'year' => 2028,
            'title' => 'Laporan Kinerja 2028',
            'doc_type' => 'laporan_kinerja',
            'target_value' => 100,
        ]);

        $this->assertContains(2028, \App\Support\Nav::sakipYears());
        $this->get('/')->assertOk()->assertSee(route('public.sakip', ['year' => 2028]), false);
        $this->get(route('public.sakip', ['year' => 2028]))->assertOk()->assertSee('SAKIP 2028');
    }

    public function test_statistik_sidebar_and_active_states_work_for_all_kinds(): void
    {
        foreach (StatisticsService::KINDS as $kind => $label) {
            $response = $this->get(route('public.statistik', ['kind' => $kind]))->assertOk();
            $response->assertSee($label);
            $response->assertSee('Data Per Wilayah (Dusun)');
            $response->assertSee('Grafik Penduduk');
            $response->assertSee('aria-current="page"', false);
        }

        $this->get(route('public.sakip', ['year' => 2026]))
            ->assertOk()
            ->assertSee('SAKIP 2026')
            ->assertSee('is-active', false);
    }

    public function test_public_statistics_never_expose_personal_data(): void
    {
        $resident = Resident::first();
        $family = $resident->family;

        foreach (array_keys(StatisticsService::KINDS) as $kind) {
            $this->get('/statistik/'.$kind)->assertDontSee($resident->nik)->assertDontSee($family->no_kk)->assertDontSee($resident->name);
        }
        $this->getJson('/api/statistics')->assertOk()->assertJsonMissing(['nik' => $resident->nik]);
    }

    public function test_staff_pages_render_for_a_privileged_user(): void
    {
        $this->loginAs('kades@penambangan.test');

        foreach (['kades.dashboard', 'staff.dashboard', 'staff.berita.index', 'staff.berita.create', 'staff.media.index', 'staff.knowledge.index',
            'staff.knowledge.create', 'staff.ai-desa.index', 'staff.pelayanan.index', 'staff.arsip.index', 'staff.kantor.antrean.index',
            'staff.kantor.pengaduan.index', 'staff.kantor.disposisi.index', 'staff.kantor.kalender.index', 'staff.monitoring.index',
            'staff.monitoring.anggaran', 'staff.monitoring.pembangunan', 'staff.data-science.index', 'staff.audit.index',
            'staff.notifikasi.index', 'staff.akun.password'] as $name) {
            $this->get(route($name))->assertOk();
        }

        $this->get(route('staff.berita.edit', News::first()->id))->assertOk();
        $this->get(route('staff.berita.preview', News::first()->id))->assertOk();
        $this->get(route('staff.knowledge.show', Document::first()->id))->assertOk();
        $this->get(route('staff.knowledge.edit', Document::first()->id))->assertOk();
        $this->get(route('staff.pelayanan.show', LetterRequest::first()->id))->assertOk();
        $this->get(route('staff.kantor.pengaduan.show', Complaint::first()->id))->assertOk();
    }

    public function test_kades_dashboard_shows_structured_insights(): void
    {
        $this->loginAs('kades@penambangan.test');

        $this->get(route('kades.dashboard'))->assertOk()
            ->assertSee('AI Insight')
            ->assertSee('melewati SLA')
            ->assertSee('berisiko terlambat')
            ->assertSee('dokumen program belum tersedia')
            ->assertSee('Realisasi program pembangunan rata-rata');
    }

    public function test_rag_answers_the_specification_questions_from_seeded_documents(): void
    {
        $this->loginAs('kades@penambangan.test');

        $budget = $this->postJson(route('public.ai.chat'), ['message' => 'Berapa anggaran pembangunan jalan?'])->assertOk()->json();
        $this->assertTrue($budget['found']);
        $this->assertStringContainsString('350.000.000', $budget['reply']);
        $this->assertNotEmpty($budget['sources']);

        $target = $this->postJson(route('public.ai.chat'), ['message' => 'Apa target RKPDes tahun 2026?'])->json();
        $this->assertTrue($target['found']);
        $this->assertSame(2026, $target['sources'][0]['year']);

        $owner = $this->postJson(route('public.ai.chat'), ['message' => 'Siapa penanggung jawab pembangunan jalan Dusun A?'])->json();
        $this->assertStringContainsString('Dewi Lestari', $owner['reply']);

        $unknown = $this->postJson(route('public.ai.chat'), ['message' => 'Berapa harga emas hari ini?'])->json();
        $this->assertFalse($unknown['found']);
    }

    public function test_public_visitor_cannot_read_kades_only_document_through_ai(): void
    {
        $this->postJson(route('public.ai.chat'), ['message' => 'Bagaimana catatan evaluasi kinerja perangkat desa semester I?'])
            ->assertJsonPath('found', false);
    }

    public function test_demo_credentials_from_the_documentation_work(): void
    {
        foreach (['kades', 'sekdes', 'admin', 'staff', 'administrasi', 'pembangunan', 'ppid', 'berita'] as $account) {
            $this->post(route('staff.login'), ['email' => $account.'@penambangan.test', 'password' => 'password'])->assertRedirect();
            $this->assertAuthenticated();
            auth()->logout();
        }
    }

    public function test_demo_status_lookups_from_demo_guide_work(): void
    {
        $this->get('/layanan/status?nomor=SRT-'.now()->year.'-0001&hp=081234560001')->assertOk()->assertDontSee('tidak ditemukan');
        $this->get('/pengaduan/status?nomor=ADU-'.now()->year.'-0001&kode=DEMO01')->assertOk()->assertDontSee('tidak ditemukan');
    }

    public function test_api_endpoints_return_json(): void
    {
        $this->getJson('/api/news')->assertOk()->assertJsonStructure(['data' => [['id', 'title', 'slug', 'url']], 'meta']);
        $this->getJson('/api/documents')->assertOk()->assertJsonStructure(['data' => [['id', 'title', 'url']]]);
        $this->getJson('/api/programs')->assertOk()->assertJsonStructure(['data' => [['id', 'name', 'progress_percent']]]);
        $this->getJson('/api/statistics')->assertOk()->assertJsonStructure(['data' => ['overview' => ['population'], 'budget' => ['percent']]]);
    }

    public function test_api_never_lists_internal_documents_or_unpublished_news(): void
    {
        $payload = json_encode($this->getJson('/api/documents')->json());
        foreach (Document::where('access_level', '!=', 'public')->get() as $internal) {
            $this->assertStringNotContainsString($internal->title, $payload);
        }

        $newsPayload = json_encode($this->getJson('/api/news')->json());
        foreach (News::where('status', '!=', 'published')->get() as $hidden) {
            $this->assertStringNotContainsString($hidden->title, $newsPayload);
        }
    }

    public function test_data_science_page_shows_anomalies_and_forecast(): void
    {
        $this->loginAs('kades@penambangan.test');

        $this->get(route('staff.data-science.index'))->assertOk()->assertSee('Deteksi Anomali')->assertSee('Prakiraan');
    }

    public function test_seeding_twice_does_not_duplicate_data(): void
    {
        $counts = [Resident::count(), Document::count(), News::count(), Complaint::count()];

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($counts, [Resident::count(), Document::count(), News::count(), Complaint::count()]);
    }
}
