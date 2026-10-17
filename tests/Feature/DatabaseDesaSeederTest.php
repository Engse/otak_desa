<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\Resident;
use App\Models\User;
use App\Services\DataQualityService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Data demo Database Desa konsisten, eksplisit "demo", dan memberi bahan nyata untuk fitur kualitas data. */
class DatabaseDesaSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_every_resident_and_family_has_a_unique_explicit_demo_id(): void
    {
        $this->assertGreaterThanOrEqual(100, Resident::count());
        $this->assertGreaterThanOrEqual(30, Family::count());

        $residentIds = Resident::pluck('demo_id');
        $this->assertSame(0, $residentIds->filter(fn ($id) => ! preg_match('/^DEMO-PEND-\d{4}$/', (string) $id))->count());
        $this->assertSame($residentIds->count(), $residentIds->unique()->count());

        $familyIds = Family::pluck('demo_id');
        $this->assertSame(0, $familyIds->filter(fn ($id) => ! preg_match('/^DEMO-KK-\d{4}$/', (string) $id))->count());
        $this->assertSame($familyIds->count(), $familyIds->unique()->count());
    }

    public function test_demo_nik_cannot_be_mistaken_for_a_real_identity(): void
    {
        $this->assertSame(0, Resident::where('nik', 'not like', '99%')->count());
        $this->assertSame(0, Family::where('no_kk', 'not like', '99%')->count());
    }

    public function test_seed_provides_realistic_findings_for_the_quality_features(): void
    {
        $s = app(DataQualityService::class)->summary();

        $this->assertGreaterThan(0, $s['complete']);
        $this->assertGreaterThan(0, $s['incomplete']);
        $this->assertGreaterThanOrEqual(4, $s['duplicates']);       // 2 pasangan duplikat demo
        $this->assertGreaterThan(0, $s['verified']);
        $this->assertGreaterThan(0, $s['needs_verification']);
        $this->assertSame(0, Resident::whereNull('religion')->count());
        $this->assertGreaterThan(1, Resident::active()->distinct()->count('dusun'));
    }

    public function test_seeded_residents_have_spread_update_dates_for_recent_activity(): void
    {
        $this->assertGreaterThan(0, Resident::where('updated_at', '>=', now()->subDays(7))->count());
        $this->assertGreaterThan(0, Resident::where('updated_at', '<', now()->subDays(20))->count());
    }

    public function test_demo_accounts_exist_for_every_required_role(): void
    {
        foreach (['kades', 'sekdes', 'admin', 'database', 'staff', 'administrasi', 'pembangunan', 'keuangan', 'berita', 'ppid'] as $account) {
            $this->assertNotNull(User::where('email', $account.'@penambangan.test')->first(), "Akun demo {$account}@ belum ada");
        }
    }

    public function test_database_pages_work_against_the_full_seed_for_every_database_role(): void
    {
        foreach (['kades', 'sekdes', 'database', 'staff'] as $account) {
            $this->post(route('staff.login'), ['email' => $account.'@penambangan.test', 'password' => 'password'])->assertRedirect();

            foreach (['staff.database.index', 'staff.database.penduduk.index', 'staff.database.keluarga.index', 'staff.database.kualitas', 'staff.database.riwayat'] as $name) {
                $this->get(route($name))->assertOk();
            }

            $first = Resident::orderBy('id')->first();
            $this->get(route('staff.database.penduduk.show', $first))->assertOk();
            $this->get(route('staff.database.keluarga.show', $first->family))->assertOk();

            $this->post(route('staff.logout'));
        }
    }

    public function test_seeding_twice_does_not_duplicate_data(): void
    {
        $residents = Resident::count();
        $families = Family::count();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($residents, Resident::count());
        $this->assertSame($families, Family::count());
    }
}
