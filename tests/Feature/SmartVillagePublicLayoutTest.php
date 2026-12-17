<?php

namespace Tests\Feature;

use App\Models\EnvironmentalReport;
use App\Models\User;
use Database\Seeders\SmartVillageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SmartVillagePublicLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        $this->seed(SmartVillageSeeder::class);
    }

    public function test_smart_village_public_pages_use_warga_layout_without_staff_sidebar(): void
    {
        $pages = [
            route('warga.pertanian') => ['data-lucide="sprout"', 'publicHarvestChart', 'chart.umd.min.js'],
            route('warga.komoditas') => ['data-lucide="tag"', 'publicCommodityChart', 'publicCommoditySelector', 'chart.umd.min.js'],
            route('warga.lingkungan') => ['data-lucide="recycle"', route('warga.lingkungan.lapor')],
        ];

        foreach ($pages as $url => $expectedFragments) {
            $response = $this->get($url)->assertOk();
            $html = $response->getContent();

            $this->assertStringContainsString('aria-label="Navigasi utama"', $html);
            $this->assertStringContainsString('flex-nowrap', $html);
            $this->assertStringContainsString('whitespace-nowrap', $html);
            $this->assertStringContainsString('SMART VILLAGE', $html);
            $this->assertStringContainsString('lucide.createIcons()', $html);
            $this->assertStringContainsString('<footer', $html);

            $this->assertStringNotContainsString('sidebar-futur', $html);
            $this->assertStringNotContainsString('topbar-glass', $html);
            $this->assertStringNotContainsString('OTAK DESA', $html);
            $this->assertStringNotContainsString('Administrator', $html);

            foreach ($expectedFragments as $fragment) {
                $this->assertStringContainsString($fragment, $html);
            }
        }
    }

    public function test_environment_report_submission_works_and_renders_single_success_alert(): void
    {
        $response = $this->post(route('warga.lingkungan.lapor'), [
            'reporter_name' => 'Warga Penguji',
            'reporter_phone' => '081234567890',
            'dusun' => 'Dusun Penambangan',
            'issue_type' => 'tumpukan_sampah',
            'location_detail' => 'Dekat jembatan irigasi RT 02',
            'description' => 'Ada tumpukan sampah plastik di bahu jalan.',
        ]);

        $response->assertRedirect(route('warga.lingkungan'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('environmental_reports', [
            'reporter_name' => 'Warga Penguji',
            'dusun' => 'Dusun Penambangan',
            'issue_type' => 'tumpukan_sampah',
        ]);

        $report = EnvironmentalReport::where('reporter_name', 'Warga Penguji')->firstOrFail();
        $html = $this->get(route('warga.lingkungan'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, "nomor tiket {$report->report_number}"));
        $this->assertStringContainsString($report->report_number, $html);
        $this->assertStringNotContainsString('sidebar-futur', $html);
    }

    public function test_environment_report_validation_errors_are_displayed_on_public_page(): void
    {
        $this->from(route('warga.lingkungan'))
            ->post(route('warga.lingkungan.lapor'), [
                'reporter_name' => '',
                'dusun' => 'Dusun Penambangan',
                'issue_type' => 'invalid_type',
                'location_detail' => '',
                'description' => '',
            ])
            ->assertRedirect(route('warga.lingkungan'))
            ->assertSessionHasErrors(['reporter_name', 'issue_type', 'location_detail', 'description']);
    }

    public function test_staff_sidebar_and_layout_do_not_render_fallback_text_for_guests_or_warga(): void
    {
        $this->assertGuest();

        $guestSidebar = view('components.staff.sidebar')->render();
        $this->assertSame('', trim($guestSidebar));
        $this->assertStringNotContainsString('Administrator', $guestSidebar);
        $this->assertStringNotContainsString('Perangkat Desa', $guestSidebar);

        $guestLayout = view('layouts.app', ['title' => 'Uji'])->render();
        $this->assertStringNotContainsString('sidebar-futur', $guestLayout);
        $this->assertStringNotContainsString('Administrator', $guestLayout);
        $this->assertStringNotContainsString('Perangkat Desa', $guestLayout);

        $warga = User::create([
            'name' => 'Warga Biasa',
            'email' => 'warga.uji@penambangan.test',
            'password' => Hash::make('password'),
            'role' => 'warga',
        ]);
        $this->actingAs($warga);

        $wargaSidebar = view('components.staff.sidebar')->render();
        $this->assertSame('', trim($wargaSidebar));
        $this->assertStringNotContainsString('Administrator', $wargaSidebar);
        $this->assertStringNotContainsString('Perangkat Desa', $wargaSidebar);
    }

    public function test_staff_smart_village_routes_stay_protected_and_keep_staff_layout(): void
    {
        foreach (['staff.pertanian.index', 'staff.komoditas.index', 'staff.lingkungan.index'] as $name) {
            $this->get(route($name))->assertRedirect(route('public.home'));
        }

        $this->loginAs('kades@penambangan.test');

        foreach (['staff.pertanian.index', 'staff.komoditas.index', 'staff.lingkungan.index'] as $name) {
            $html = $this->get(route($name))->assertOk()->getContent();
            $this->assertStringContainsString('sidebar-futur', $html);
            $this->assertStringContainsString('topbar-glass', $html);
            $this->assertStringContainsString('OTAK DESA', $html);
        }
    }
}
