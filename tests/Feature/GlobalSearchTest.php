<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\Family;
use App\Models\Resident;
use App\Models\User;
use App\Models\VillageEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pencarian global topbar staf: hasil dibatasi izin; tidak membocorkan NIK, dokumen rahasia, atau modul terlarang.
 * Ditulis tanpa dapat dijalankan (tidak ada PHP di environment pembuat).
 */
class GlobalSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
    }

    private function resident(string $name): Resident
    {
        $family = Family::create(['no_kk' => '9940000000000001', 'head_name' => 'Kepala '.$name, 'rt' => '01', 'rw' => '01', 'dusun' => 'Dusun A']);
        $family->update(['demo_id' => Family::demoIdFor($family->id)]);

        $resident = Resident::create([
            'family_id' => $family->id, 'nik' => '9940000000000002', 'name' => $name, 'gender' => 'L', 'rt' => '01', 'rw' => '01',
            'dusun' => 'Dusun A', 'is_active' => true,
        ]);
        $resident->update(['demo_id' => Resident::demoIdFor($resident->id)]);

        return $resident->fresh();
    }

    private function searchGroups(string $q): array
    {
        return collect($this->getJson(route('staff.search', ['q' => $q]))->assertOk()->json('groups'))->keyBy('key')->all();
    }

    public function test_guest_cannot_search(): void
    {
        $this->getJson(route('staff.search', ['q' => 'budi']))->assertUnauthorized();
    }

    public function test_response_shape_and_minimum_length(): void
    {
        $this->loginAs('database@penambangan.test');
        $this->resident('Budi Santoso');

        $this->getJson(route('staff.search', ['q' => 'budi']))->assertOk()->assertJsonStructure(['query', 'min_length', 'groups' => [['key', 'label', 'icon', 'items' => [['title', 'subtitle', 'url']]]]]);
        $this->assertSame([], $this->getJson(route('staff.search', ['q' => 'b']))->json('groups')); // < 2 huruf
        $this->assertSame([], $this->getJson(route('staff.search'))->json('groups'));
        $this->assertSame([], $this->getJson(route('staff.search', ['q' => ['budi']]))->json('groups')); // array bukan string
    }

    public function test_resident_results_use_demo_id_and_never_expose_nik(): void
    {
        $this->loginAs('database@penambangan.test');
        $resident = $this->resident('Budi Santoso');

        $response = $this->getJson(route('staff.search', ['q' => 'budi']))->assertOk();
        $groups = collect($response->json('groups'))->keyBy('key');

        $this->assertSame('Budi Santoso', $groups['penduduk']['items'][0]['title']);
        $this->assertStringContainsString($resident->demo_id, $groups['penduduk']['items'][0]['subtitle']);
        $this->assertSame(route('staff.database.penduduk.show', $resident), $groups['penduduk']['items'][0]['url']);
        $this->assertArrayHasKey('keluarga', $groups->all());
        $this->assertStringNotContainsString($resident->nik, $response->getContent());
        $this->assertStringNotContainsString('9940000000000001', $response->getContent()); // No. KK

        $byId = $this->getJson(route('staff.search', ['q' => $resident->demo_id]))->json('groups');
        $this->assertSame('penduduk', $byId[0]['key']);
    }

    public function test_archived_residents_are_not_found(): void
    {
        $this->loginAs('database@penambangan.test');
        $this->resident('Budi Diarsipkan')->update(['is_active' => false]);

        $this->assertArrayNotHasKey('penduduk', $this->searchGroups('diarsipkan'));
    }

    public function test_groups_are_limited_by_the_users_permissions(): void
    {
        $resident = $this->resident('Siti Rahayu');
        Complaint::create(['complaint_number' => 'PGD-UJI-1', 'subject' => 'Jalan rusak Siti', 'description' => 'x', 'status' => 'open', 'submitted_at' => now()]);

        $this->loginAs('berita@penambangan.test'); // tanpa resident.view / complaint.manage
        $this->assertArrayNotHasKey('penduduk', $this->searchGroups('siti'));
        $this->assertArrayNotHasKey('pengaduan', $this->searchGroups('siti'));
        $this->assertSame([], $this->getJson(route('staff.search', ['q' => $resident->demo_id]))->json('groups'));

        $this->loginAs('staff@penambangan.test'); // pelayanan: resident.view + complaint.manage
        $this->assertArrayHasKey('penduduk', $this->searchGroups('siti'));
        $this->assertArrayHasKey('pengaduan', $this->searchGroups('siti'));

        $this->loginAs('database@penambangan.test'); // operator database: resident.view, tanpa complaint.manage
        $this->assertArrayHasKey('penduduk', $this->searchGroups('siti'));
        $this->assertArrayNotHasKey('pengaduan', $this->searchGroups('siti'));
    }

    public function test_restricted_documents_are_hidden_from_staff_but_visible_to_kades(): void
    {
        $this->makeDocument(['title' => 'Notulen Rahasia Uji', 'access_level' => 'kades']);
        $this->makeDocument(['title' => 'Notulen Internal Uji', 'access_level' => 'staff']);
        $this->makeDocument(['title' => 'Notulen Publik Uji', 'access_level' => 'public']);

        $this->loginAs('staff@penambangan.test');
        $titles = collect($this->searchGroups('notulen')['dokumen']['items'])->pluck('title')->sort()->values()->all();
        $this->assertSame(['Notulen Internal Uji', 'Notulen Publik Uji'], $titles);

        $this->loginAs('kades@penambangan.test');
        $titles = collect($this->searchGroups('notulen')['dokumen']['items'])->pluck('title')->sort()->values()->all();
        $this->assertSame(['Notulen Internal Uji', 'Notulen Publik Uji', 'Notulen Rahasia Uji'], $titles);

        $this->loginAs('berita@penambangan.test'); // tanpa document.view
        $this->assertArrayNotHasKey('dokumen', $this->searchGroups('notulen'));
    }

    public function test_wildcards_and_sql_fragments_are_treated_as_literal_text(): void
    {
        $this->loginAs('kades@penambangan.test');
        $this->resident('Orang Biasa');

        foreach (['%%', '__', "' OR '1'='1", '%\' OR 1=1 --'] as $evil) {
            $this->assertSame([], $this->getJson(route('staff.search', ['q' => $evil]))->json('groups'), $evil);
        }
    }

    public function test_agenda_is_searchable_by_every_staff_member(): void
    {
        $kades = User::where('email', 'kades@penambangan.test')->firstOrFail();
        VillageEvent::create(['title' => 'Gotong Royong Uji', 'slug' => 'gotong-royong-uji', 'start_at' => now()->addDay(), 'created_by' => $kades->id, 'is_public' => true]);

        $this->loginAs('berita@penambangan.test');

        $this->assertSame('Gotong Royong Uji', $this->searchGroups('gotong')['agenda']['items'][0]['title']);
    }

    public function test_search_box_is_rendered_in_the_staff_layout(): void
    {
        $this->loginAs('staff@penambangan.test');

        $this->get(route('staff.dashboard'))->assertOk()->assertSee('id="global-search"', false)->assertSee(route('staff.search'), false);
    }
}
