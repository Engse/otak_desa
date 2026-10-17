<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Family;
use App\Models\Resident;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Database Desa: akses per role, CRUD penduduk & keluarga, validasi relasi, privasi NIK,
 * pencarian/filter/urutan/paginasi (di database), arsip, verifikasi, ekspor.
 *
 * CATATAN: tes ini ditulis tanpa dapat dijalankan (environment pembuat tidak punya PHP).
 * Jalankan `php artisan test --filter=DatabaseDesa` pada mesin dengan PHP 8.2+.
 */
class DatabaseDesaTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
    }

    // ------------------------------------------------------------ helper

    private function family(array $o = []): Family
    {
        $this->seq++;
        $family = Family::create($o + [
            'no_kk' => '99'.sprintf('%014d', 50000000000000 + $this->seq),
            'head_name' => 'Kepala '.$this->seq,
            'address' => 'Jl. Contoh '.$this->seq,
            'rt' => '01', 'rw' => '01', 'dusun' => 'Dusun A',
        ]);
        $family->update(['demo_id' => Family::demoIdFor($family->id)]);

        return $family->fresh();
    }

    private function resident(array $o = []): Resident
    {
        $this->seq++;
        $family = isset($o['family_id']) ? Family::findOrFail($o['family_id']) : $this->family();

        $resident = Resident::create($o + [
            'family_id' => $family->id,
            'nik' => '99'.sprintf('%014d', 60000000000000 + $this->seq),
            'name' => 'Warga '.$this->seq,
            'gender' => 'L', 'birth_place' => 'Sidoarjo', 'birth_date' => now()->subYears(30)->toDateString(),
            'religion' => 'Islam', 'education' => 'SMA/Sederajat', 'occupation' => 'Wiraswasta', 'marital_status' => 'Kawin',
            'family_relation' => 'Anak', 'rt' => $family->rt, 'rw' => $family->rw, 'dusun' => $family->dusun,
            'is_active' => true,
        ]);
        $resident->update(['demo_id' => Resident::demoIdFor($resident->id)]);

        return $resident->fresh();
    }

    private function payload(array $o = []): array
    {
        return $o + [
            'nik' => '9900000000000001', 'name' => 'Budi Contoh', 'gender' => 'L', 'birth_place' => 'Sidoarjo',
            'birth_date' => '1990-05-17', 'religion' => 'Islam', 'education' => 'SMA/Sederajat', 'occupation' => 'Wiraswasta',
            'marital_status' => 'Kawin', 'family_relation' => 'Kepala Keluarga', 'rt' => '01', 'rw' => '01', 'dusun' => 'Dusun A',
        ];
    }

    private function names($paginator): array
    {
        return $paginator->pluck('name')->values()->all();
    }

    // ------------------------------------------------------------ akses (RBAC)

    /** @return array<string, array{0:string,1:string,2:int}> */
    public static function accessMatrix(): array
    {
        return [
            'operator db -> ringkasan' => ['database@penambangan.test', 'staff.database.index', 200],
            'operator db -> penduduk' => ['database@penambangan.test', 'staff.database.penduduk.index', 200],
            'operator db -> tambah' => ['database@penambangan.test', 'staff.database.penduduk.create', 200],
            'operator db -> keluarga' => ['database@penambangan.test', 'staff.database.keluarga.index', 200],
            'operator db -> import' => ['database@penambangan.test', 'staff.database.import.form', 200],
            'operator db -> kualitas' => ['database@penambangan.test', 'staff.database.kualitas', 200],
            'operator db -> riwayat' => ['database@penambangan.test', 'staff.database.riwayat', 200],
            'operator db -> ekspor' => ['database@penambangan.test', 'staff.database.penduduk.export', 200],
            'berita -> ringkasan' => ['berita@penambangan.test', 'staff.database.index', 403],
            'berita -> penduduk' => ['berita@penambangan.test', 'staff.database.penduduk.index', 403],
            'ppid -> penduduk' => ['ppid@penambangan.test', 'staff.database.penduduk.index', 403],
            'pembangunan -> keluarga' => ['pembangunan@penambangan.test', 'staff.database.keluarga.index', 403],
            'keuangan -> penduduk' => ['keuangan@penambangan.test', 'staff.database.penduduk.index', 403],
            'pelayanan -> penduduk' => ['staff@penambangan.test', 'staff.database.penduduk.index', 200],
            'pelayanan -> tambah' => ['staff@penambangan.test', 'staff.database.penduduk.create', 403],
            'pelayanan -> import' => ['staff@penambangan.test', 'staff.database.import.form', 403],
            'pelayanan -> ekspor' => ['staff@penambangan.test', 'staff.database.penduduk.export', 403],
            'administrasi -> tambah' => ['administrasi@penambangan.test', 'staff.database.penduduk.create', 200],
            'administrasi -> import' => ['administrasi@penambangan.test', 'staff.database.import.form', 403],
            'administrasi -> ekspor' => ['administrasi@penambangan.test', 'staff.database.penduduk.export', 403],
            'sekdes -> penduduk' => ['sekdes@penambangan.test', 'staff.database.penduduk.index', 200],
            'kades -> import' => ['kades@penambangan.test', 'staff.database.import.form', 200],
            'kades -> kualitas' => ['kades@penambangan.test', 'staff.database.kualitas', 200],
        ];
    }

    #[DataProvider('accessMatrix')]
    public function test_role_access_matrix(string $email, string $routeName, int $expected): void
    {
        $this->loginAs($email);

        $this->get(route($routeName))->assertStatus($expected);
    }

    public function test_guest_is_redirected_from_every_database_route(): void
    {
        foreach (['staff.database.index', 'staff.database.penduduk.index', 'staff.database.keluarga.index', 'staff.database.kualitas', 'staff.database.import.form'] as $name) {
            $this->get(route($name))->assertRedirect();
        }
    }

    public function test_write_routes_reject_users_without_permission(): void
    {
        $resident = $this->resident();
        $this->loginAs('staff@penambangan.test'); // staff pelayanan: hanya resident.view

        $this->post(route('staff.database.penduduk.store'), $this->payload())->assertForbidden();
        $this->put(route('staff.database.penduduk.update', $resident), $this->payload())->assertForbidden();
        $this->patch(route('staff.database.penduduk.verify', $resident), ['status' => 'verified'])->assertForbidden();
        $this->patch(route('staff.database.penduduk.archive', $resident))->assertForbidden();
        $this->post(route('staff.database.keluarga.store'), [])->assertForbidden();
        $this->assertDatabaseCount('residents', 1);
    }

    public function test_sidebar_shows_database_menu_only_to_permitted_roles(): void
    {
        $this->loginAs('database@penambangan.test');
        $this->get(route('staff.dashboard'))->assertOk()->assertSee('Database Desa')->assertSee('Import Data');

        $this->loginAs('staff@penambangan.test');
        $this->get(route('staff.dashboard'))->assertOk()->assertSee('Database Desa')->assertDontSee('Import Data');

        $this->loginAs('berita@penambangan.test');
        $this->get(route('staff.dashboard'))->assertOk()->assertDontSee('Database Desa');
    }

    // ------------------------------------------------------------ tambah & validasi

    public function test_operator_can_create_resident_and_it_is_audited(): void
    {
        $this->loginAs('database@penambangan.test');
        $family = $this->family();

        $response = $this->post(route('staff.database.penduduk.store'), $this->payload(['family_id' => $family->id]));

        $resident = Resident::where('nik', '9900000000000001')->firstOrFail();
        $response->assertRedirect(route('staff.database.penduduk.show', $resident));
        $this->assertSame('DEMO-PEND-'.str_pad((string) $resident->id, 4, '0', STR_PAD_LEFT), $resident->demo_id);
        $this->assertSame('needs_verification', $resident->data_status);
        $this->assertTrue($resident->is_active);
        $this->assertDatabaseHas('audit_logs', ['module' => 'penduduk', 'action' => 'create', 'record_type' => 'Resident', 'record_id' => (string) $resident->id]);
    }

    public function test_head_of_family_syncs_family_head_name_in_same_transaction(): void
    {
        $this->loginAs('database@penambangan.test');
        $family = $this->family(['head_name' => 'Nama Lama']);

        $this->post(route('staff.database.penduduk.store'), $this->payload(['family_id' => $family->id, 'name' => 'Kepala Baru']));

        $this->assertSame('Kepala Baru', $family->fresh()->head_name);
    }

    public function test_validation_rejects_bad_nik_and_duplicate_nik(): void
    {
        $this->loginAs('database@penambangan.test');
        $existing = $this->resident();

        $this->post(route('staff.database.penduduk.store'), $this->payload(['nik' => '123']))->assertSessionHasErrors('nik');
        $this->post(route('staff.database.penduduk.store'), $this->payload(['nik' => 'abcdefghijklmnop']))->assertSessionHasErrors('nik');
        $this->post(route('staff.database.penduduk.store'), $this->payload(['nik' => $existing->nik]))->assertSessionHasErrors('nik');
        $this->assertDatabaseCount('residents', 1);
    }

    public function test_validation_rejects_missing_required_and_future_birth_date_and_unknown_options(): void
    {
        $this->loginAs('database@penambangan.test');

        $this->post(route('staff.database.penduduk.store'), $this->payload(['name' => '']))->assertSessionHasErrors('name');
        $this->post(route('staff.database.penduduk.store'), $this->payload(['gender' => 'X']))->assertSessionHasErrors('gender');
        $this->post(route('staff.database.penduduk.store'), $this->payload(['birth_date' => now()->addDay()->toDateString()]))->assertSessionHasErrors('birth_date');
        $this->post(route('staff.database.penduduk.store'), $this->payload(['religion' => 'Pemuja Kode']))->assertSessionHasErrors('religion');
        $this->post(route('staff.database.penduduk.store'), $this->payload(['family_id' => 99999]))->assertSessionHasErrors('family_id');
        $this->post(route('staff.database.penduduk.store'), $this->payload(['rt' => '']))->assertSessionHasErrors('rt');
        $this->assertDatabaseCount('residents', 0);
    }

    public function test_resident_region_must_match_family_region(): void
    {
        $this->loginAs('database@penambangan.test');
        $family = $this->family(['rt' => '02', 'rw' => '01']);

        $this->post(route('staff.database.penduduk.store'), $this->payload(['family_id' => $family->id, 'rt' => '01']))->assertSessionHasErrors('rt');
        $this->post(route('staff.database.penduduk.store'), $this->payload(['family_id' => $family->id, 'rt' => '02', 'dusun' => 'Dusun Lain']))->assertSessionHasErrors('dusun');
        $this->assertDatabaseCount('residents', 0);

        $this->post(route('staff.database.penduduk.store'), $this->payload(['family_id' => $family->id, 'rt' => '2']))->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('residents', ['nik' => '9900000000000001', 'rt' => '02']);
    }

    public function test_a_family_cannot_have_two_active_heads(): void
    {
        $this->loginAs('database@penambangan.test');
        $family = $this->family();
        $this->resident(['family_id' => $family->id, 'family_relation' => 'Kepala Keluarga']);

        $this->post(route('staff.database.penduduk.store'), $this->payload([
            'nik' => '9900000000000002', 'name' => 'Calon Kepala Dua', 'family_id' => $family->id,
        ]))->assertSessionHasErrors('family_relation');
        $this->assertDatabaseMissing('residents', ['nik' => '9900000000000002']);
    }

    public function test_duplicate_person_needs_explicit_confirmation(): void
    {
        $this->loginAs('database@penambangan.test');
        $family = $this->family();
        $this->resident(['family_id' => $family->id, 'name' => 'Budi Contoh', 'birth_date' => '1990-05-17', 'gender' => 'L']);

        $payload = $this->payload(['nik' => '9900000000000077', 'family_id' => $family->id, 'family_relation' => 'Anak']);

        $this->post(route('staff.database.penduduk.store'), $payload)->assertSessionHasErrors('confirm_duplicate');
        $this->assertDatabaseMissing('residents', ['nik' => '9900000000000077']);

        $this->post(route('staff.database.penduduk.store'), $payload + ['confirm_duplicate' => 1])->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('residents', ['nik' => '9900000000000077']);
    }

    // ------------------------------------------------------------ ubah, verifikasi, arsip

    public function test_update_records_changes_and_resets_verification(): void
    {
        $user = $this->loginAs('sekdes@penambangan.test');
        $resident = $this->resident(['name' => 'Nama Awal', 'data_status' => 'verified', 'verified_at' => now(), 'verified_by' => $user->id]);

        $this->put(route('staff.database.penduduk.update', $resident), [
            'nik' => $resident->nik, 'name' => 'Nama Diubah', 'gender' => 'L', 'rt' => $resident->rt, 'rw' => $resident->rw, 'dusun' => $resident->dusun,
        ])->assertRedirect(route('staff.database.penduduk.show', $resident));

        $fresh = $resident->fresh();
        $this->assertSame('Nama Diubah', $fresh->name);
        $this->assertSame('needs_verification', $fresh->data_status);
        $this->assertNull($fresh->verified_at);

        $log = AuditLog::where('action', 'update')->where('record_id', (string) $resident->id)->firstOrFail();
        $this->assertSame(['dari' => 'Nama Awal', 'menjadi' => 'Nama Diubah'], $log->metadata['changes']['name']);
        $this->assertArrayNotHasKey('nik', $log->metadata['changes']); // NIK tidak berubah
    }

    public function test_update_with_no_changes_does_not_touch_verification_or_audit(): void
    {
        $user = $this->loginAs('sekdes@penambangan.test');
        $resident = $this->resident(['data_status' => 'verified', 'verified_at' => now(), 'verified_by' => $user->id]);

        $this->put(route('staff.database.penduduk.update', $resident), [
            'nik' => $resident->nik, 'name' => $resident->name, 'gender' => 'L', 'rt' => $resident->rt, 'rw' => $resident->rw, 'dusun' => $resident->dusun,
        ])->assertRedirect();

        $this->assertSame('verified', $resident->fresh()->data_status);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'update', 'record_id' => (string) $resident->id]);
    }

    public function test_user_without_sensitive_permission_cannot_change_or_see_full_nik(): void
    {
        $resident = $this->resident();
        $this->loginAs('administrasi@penambangan.test'); // resident.edit tanpa resident.sensitive

        $this->get(route('staff.database.penduduk.edit', $resident))->assertOk()
            ->assertDontSee($resident->nik)->assertSee($resident->masked_nik);

        $this->put(route('staff.database.penduduk.update', $resident), [
            'nik' => '9900000000009999', 'name' => $resident->name, 'gender' => 'L', 'rt' => $resident->rt, 'rw' => $resident->rw,
        ])->assertSessionHasErrors('nik');
        $this->assertSame($resident->nik, $resident->fresh()->nik);

        $this->put(route('staff.database.penduduk.update', $resident), [
            'name' => 'Tanpa NIK', 'gender' => 'L', 'rt' => $resident->rt, 'rw' => $resident->rw,
        ])->assertSessionDoesntHaveErrors();
        $this->assertSame('Tanpa NIK', $resident->fresh()->name);
    }

    public function test_verify_and_unverify(): void
    {
        $user = $this->loginAs('administrasi@penambangan.test');
        $resident = $this->resident();

        $this->patch(route('staff.database.penduduk.verify', $resident), ['status' => 'verified'])->assertRedirect();
        $fresh = $resident->fresh();
        $this->assertSame('verified', $fresh->data_status);
        $this->assertSame($user->id, $fresh->verified_by);
        $this->assertNotNull($fresh->verified_at);

        $this->patch(route('staff.database.penduduk.verify', $resident), ['status' => 'needs_verification'])->assertRedirect();
        $this->assertNull($resident->fresh()->verified_at);

        $this->patch(route('staff.database.penduduk.verify', $resident), ['status' => 'asal'])->assertSessionHasErrors('status');
        $this->assertDatabaseHas('audit_logs', ['action' => 'verify', 'record_id' => (string) $resident->id]);
    }

    public function test_archive_and_restore_require_delete_permission_and_keep_data(): void
    {
        $resident = $this->resident(['name' => 'Akan Diarsipkan']);

        $this->loginAs('database@penambangan.test'); // tidak punya resident.delete
        $this->patch(route('staff.database.penduduk.archive', $resident))->assertForbidden();
        $this->assertTrue($resident->fresh()->is_active);

        $this->loginAs('sekdes@penambangan.test');
        $this->patch(route('staff.database.penduduk.archive', $resident), ['reason' => 'Pindah domisili'])->assertRedirect(route('staff.database.penduduk.index'));

        $fresh = $resident->fresh();
        $this->assertFalse($fresh->is_active);
        $this->assertNotNull($fresh->archived_at);
        $this->assertSame('Pindah domisili', $fresh->archive_reason);
        $this->assertDatabaseHas('residents', ['id' => $resident->id]); // tidak terhapus

        $this->get(route('staff.database.penduduk.index'))->assertDontSee('Akan Diarsipkan');
        $this->get(route('staff.database.penduduk.index', ['status' => 'archived']))->assertSee('Akan Diarsipkan');

        $this->patch(route('staff.database.penduduk.restore', $resident))->assertRedirect();
        $this->assertTrue($resident->fresh()->is_active);
        $this->assertNull($resident->fresh()->archived_at);
    }

    // ------------------------------------------------------------ privasi NIK

    public function test_full_nik_is_shown_only_with_sensitive_permission_and_access_is_audited(): void
    {
        $resident = $this->resident();

        $this->loginAs('database@penambangan.test'); // resident.sensitive
        $this->get(route('staff.database.penduduk.show', $resident))->assertOk()->assertSee($resident->nik);
        $this->assertDatabaseHas('audit_logs', ['action' => 'view_sensitive', 'record_id' => (string) $resident->id]);

        $this->loginAs('staff@penambangan.test'); // tanpa resident.sensitive
        $this->get(route('staff.database.penduduk.show', $resident))->assertOk()
            ->assertDontSee($resident->nik)->assertSee($resident->masked_nik);
    }

    public function test_lists_never_show_full_nik_or_no_kk(): void
    {
        $resident = $this->resident();
        $family = $resident->family;

        foreach (['database@penambangan.test', 'kades@penambangan.test'] as $email) {
            $this->loginAs($email);
            $this->get(route('staff.database.penduduk.index'))->assertOk()->assertDontSee($resident->nik)->assertSee($resident->demo_id);
            $this->get(route('staff.database.keluarga.index'))->assertOk()->assertDontSee($family->no_kk)->assertSee($family->demo_id);
        }
    }

    public function test_family_detail_masks_no_kk_without_sensitive_permission(): void
    {
        $family = $this->family();

        $this->loginAs('staff@penambangan.test');
        $this->get(route('staff.database.keluarga.show', $family))->assertOk()->assertDontSee($family->no_kk)->assertSee($family->masked_no_kk);

        $this->loginAs('database@penambangan.test');
        $this->get(route('staff.database.keluarga.show', $family))->assertOk()->assertSee($family->no_kk);
    }

    // ------------------------------------------------------------ pencarian, filter, urutan, paginasi (di database)

    public function test_search_filters_in_the_database_by_name_and_demo_id(): void
    {
        $alpha = $this->resident(['name' => 'Alpha Satu']);
        $this->resident(['name' => 'Beta Dua']);
        $this->loginAs('database@penambangan.test');

        $this->get(route('staff.database.penduduk.index', ['q' => 'alpha']))->assertOk()
            ->assertViewHas('residents', fn ($p) => $this->names($p) === ['Alpha Satu'] && $p->total() === 1);

        $this->get(route('staff.database.penduduk.index', ['q' => $alpha->demo_id]))->assertOk()
            ->assertViewHas('residents', fn ($p) => $this->names($p) === ['Alpha Satu']);

        $this->get(route('staff.database.penduduk.index', ['q' => 'tidak-ada-orang-ini']))->assertOk()
            ->assertViewHas('residents', fn ($p) => $p->total() === 0)->assertSee('Tidak ada penduduk yang cocok');
    }

    public function test_search_treats_wildcards_and_sql_as_plain_text(): void
    {
        $this->resident(['name' => 'Orang Biasa']);
        $this->loginAs('database@penambangan.test');

        foreach (['%', '_', "' OR 1=1 --", '%\' OR \'1\'=\'1'] as $evil) {
            $this->get(route('staff.database.penduduk.index', ['q' => $evil]))->assertOk()
                ->assertViewHas('residents', fn ($p) => $p->total() === 0);
        }
    }

    public function test_filters_by_dusun_gender_and_rt_rw(): void
    {
        $a = $this->family(['dusun' => 'Dusun A', 'rt' => '01', 'rw' => '01']);
        $b = $this->family(['dusun' => 'Dusun B', 'rt' => '03', 'rw' => '02']);
        $this->resident(['family_id' => $a->id, 'name' => 'Ani', 'gender' => 'P']);
        $this->resident(['family_id' => $a->id, 'name' => 'Ali', 'gender' => 'L']);
        $this->resident(['family_id' => $b->id, 'name' => 'Bima', 'gender' => 'L']);
        $this->loginAs('database@penambangan.test');

        $names = fn (array $q) => $this->get(route('staff.database.penduduk.index', $q))->viewData('residents')->pluck('name')->sort()->values()->all();

        $this->assertSame(['Ali', 'Ani'], $names(['dusun' => 'Dusun A']));
        $this->assertSame(['Ali', 'Bima'], $names(['gender' => 'L']));
        $this->assertSame(['Bima'], $names(['dusun' => 'Dusun B', 'gender' => 'L']));
        $this->assertSame(['Bima'], $names(['rw' => '02', 'rt' => '03']));
        $this->assertSame(['Ani'], $names(['q' => 'an', 'gender' => 'P']));
    }

    public function test_age_group_filter_respects_exact_boundaries(): void
    {
        $family = $this->family();
        foreach ([0, 5, 6, 12, 13, 17, 18, 59, 60, 85] as $age) {
            $this->resident(['family_id' => $family->id, 'name' => sprintf('Umur %02d', $age), 'birth_date' => now()->subYears($age)->toDateString()]);
        }
        $this->resident(['family_id' => $family->id, 'name' => 'Tanpa Tanggal Lahir', 'birth_date' => null]);
        $this->loginAs('database@penambangan.test');

        $group = fn (string $g) => $this->get(route('staff.database.penduduk.index', ['age_group' => $g]))->viewData('residents')->pluck('name')->sort()->values()->all();

        $this->assertSame(['Umur 00', 'Umur 05'], $group('balita'));
        $this->assertSame(['Umur 06', 'Umur 12'], $group('anak'));
        $this->assertSame(['Umur 13', 'Umur 17'], $group('remaja'));
        $this->assertSame(['Umur 18', 'Umur 59'], $group('dewasa'));
        $this->assertSame(['Umur 60', 'Umur 85'], $group('lansia'));
        $this->get(route('staff.database.penduduk.index', ['age_group' => 'bukan-kelompok']))->assertOk(); // diabaikan, bukan error
    }

    public function test_status_and_updated_date_filters(): void
    {
        $verified = $this->resident(['name' => 'Sudah Verifikasi', 'data_status' => 'verified']);
        $this->resident(['name' => 'Belum Verifikasi', 'data_status' => 'needs_verification']);
        $old = $this->resident(['name' => 'Data Lama']);
        \Illuminate\Support\Facades\DB::table('residents')->where('id', $old->id)->update(['updated_at' => now()->subDays(40)]);
        $this->loginAs('database@penambangan.test');

        $names = fn (array $q) => $this->get(route('staff.database.penduduk.index', $q))->viewData('residents')->pluck('name')->sort()->values()->all();

        $this->assertSame(['Sudah Verifikasi'], $names(['data_status' => 'verified']));
        $this->assertSame(['Belum Verifikasi', 'Data Lama'], $names(['data_status' => 'needs_verification']));
        $this->assertSame(['Belum Verifikasi', 'Sudah Verifikasi'], $names(['updated_from' => now()->subDays(7)->toDateString()]));
        $this->assertSame(['Data Lama'], $names(['updated_to' => now()->subDays(30)->toDateString()]));
        $this->assertSame(3, count($names(['updated_from' => 'bukan-tanggal']))); // input tidak valid diabaikan
    }

    public function test_sorting_uses_whitelisted_columns_in_the_database(): void
    {
        $family = $this->family();
        foreach (['Budi', 'Ana', 'Cici'] as $name) {
            $this->resident(['family_id' => $family->id, 'name' => $name]);
        }
        $this->loginAs('database@penambangan.test');

        $order = fn (array $q) => $this->names($this->get(route('staff.database.penduduk.index', $q))->viewData('residents'));

        $this->assertSame(['Ana', 'Budi', 'Cici'], $order(['sort' => 'name', 'dir' => 'asc']));
        $this->assertSame(['Cici', 'Budi', 'Ana'], $order(['sort' => 'name', 'dir' => 'desc']));
        $this->assertSame(['Ana', 'Budi', 'Cici'], $order(['sort' => 'nik; DROP TABLE residents', 'dir' => 'sideways'])); // kolom/arah tak dikenal -> default
        $this->get(route('staff.database.penduduk.index', ['sort' => ['a'], 'dir' => ['b'], 'q' => ['c']]))->assertOk(); // array bukan string -> tidak error 500
        $this->assertDatabaseCount('residents', 3);
    }

    public function test_pagination_is_server_side_and_keeps_filters(): void
    {
        $family = $this->family();
        for ($i = 1; $i <= 17; $i++) {
            $this->resident(['family_id' => $family->id, 'name' => sprintf('Warga Halaman %02d', $i)]);
        }
        $this->loginAs('database@penambangan.test');

        $this->get(route('staff.database.penduduk.index', ['q' => 'Halaman']))->assertOk()
            ->assertViewHas('residents', fn ($p) => $p->count() === 15 && $p->total() === 17 && $p->lastPage() === 2);

        $page2 = $this->get(route('staff.database.penduduk.index', ['q' => 'Halaman', 'page' => 2]));
        $page2->assertOk()->assertViewHas('residents', fn ($p) => $p->count() === 2 && $p->currentPage() === 2);
        $this->assertSame(['Warga Halaman 16', 'Warga Halaman 17'], $this->names($page2->viewData('residents')));
    }

    // ------------------------------------------------------------ ekspor

    public function test_export_follows_filters_excludes_nik_and_is_audited(): void
    {
        $a = $this->family(['dusun' => 'Dusun A']);
        $b = $this->family(['dusun' => 'Dusun B']);
        $inA = $this->resident(['family_id' => $a->id, 'name' => 'Warga Dalam Filter']);
        $inB = $this->resident(['family_id' => $b->id, 'name' => 'Warga Luar Filter']);
        $this->loginAs('database@penambangan.test');

        $response = $this->get(route('staff.database.penduduk.export', ['dusun' => 'Dusun A']));
        $response->assertOk();
        $this->assertStringContainsString('penduduk-demo-', (string) $response->headers->get('content-disposition'));

        $csv = $response->streamedContent();
        $this->assertStringContainsString('ID Penduduk', $csv);
        $this->assertStringContainsString($inA->demo_id, $csv);
        $this->assertStringContainsString('Warga Dalam Filter', $csv);
        $this->assertStringNotContainsString('Warga Luar Filter', $csv);
        $this->assertStringNotContainsString($inA->nik, $csv);
        $this->assertStringNotContainsString($a->no_kk, $csv);

        $log = AuditLog::where('module', 'penduduk')->where('action', 'export')->firstOrFail();
        $this->assertSame(1, $log->metadata['rows']);
        $this->assertSame('Dusun A', $log->metadata['filters']['dusun']);
    }

    public function test_export_neutralizes_spreadsheet_formulas(): void
    {
        $this->resident(['name' => '=HYPERLINK("http://jahat")']);
        $this->loginAs('database@penambangan.test');

        $csv = $this->get(route('staff.database.penduduk.export'))->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_export_is_denied_without_permission_and_leaves_no_audit_entry(): void
    {
        $this->resident();
        $this->loginAs('staff@penambangan.test');

        $this->get(route('staff.database.penduduk.export'))->assertForbidden();
        $this->assertDatabaseMissing('audit_logs', ['action' => 'export', 'module' => 'penduduk']);
    }

    // ------------------------------------------------------------ keluarga

    public function test_family_crud_assigns_demo_id_and_audits(): void
    {
        $this->loginAs('database@penambangan.test');

        $response = $this->post(route('staff.database.keluarga.store'), [
            'no_kk' => '9900000000008888', 'head_name' => 'Kepala Baru', 'address' => 'Jl. Baru', 'rt' => '4', 'rw' => '2', 'dusun' => 'Dusun C',
        ]);

        $family = Family::where('no_kk', '9900000000008888')->firstOrFail();
        $response->assertRedirect(route('staff.database.keluarga.show', $family));
        $this->assertSame('DEMO-KK-'.str_pad((string) $family->id, 4, '0', STR_PAD_LEFT), $family->demo_id);
        $this->assertSame('04', $family->rt);
        $this->assertDatabaseHas('audit_logs', ['action' => 'create', 'record_type' => 'Family', 'record_id' => (string) $family->id]);

        $this->post(route('staff.database.keluarga.store'), ['no_kk' => '9900000000008888', 'head_name' => 'X', 'rt' => '1', 'rw' => '1', 'dusun' => 'D'])
            ->assertSessionHasErrors('no_kk'); // No. KK unik
    }

    public function test_changing_family_region_updates_all_members_in_one_transaction(): void
    {
        $this->loginAs('database@penambangan.test');
        $family = $this->family();
        $m1 = $this->resident(['family_id' => $family->id]);
        $m2 = $this->resident(['family_id' => $family->id]);

        $this->put(route('staff.database.keluarga.update', $family), [
            'no_kk' => $family->no_kk, 'head_name' => $family->head_name, 'address' => 'Jl. Pindah', 'rt' => '07', 'rw' => '03', 'dusun' => 'Dusun Baru',
        ])->assertRedirect(route('staff.database.keluarga.show', $family));

        foreach ([$m1, $m2] as $member) {
            $fresh = $member->fresh();
            $this->assertSame(['07', '03', 'Dusun Baru'], [$fresh->rt, $fresh->rw, $fresh->dusun]);
        }
        $log = AuditLog::where('record_type', 'Family')->where('action', 'update')->firstOrFail();
        $this->assertTrue($log->metadata['members_region_updated']);
    }

    public function test_family_head_name_cannot_be_changed_from_family_form(): void
    {
        $this->loginAs('database@penambangan.test');
        $family = $this->family(['head_name' => 'Nama Tetap']);

        $this->put(route('staff.database.keluarga.update', $family), [
            'no_kk' => $family->no_kk, 'head_name' => 'Nama Coba Ubah', 'rt' => '01', 'rw' => '01', 'dusun' => 'Dusun A',
        ])->assertRedirect();

        $this->assertSame('Nama Tetap', $family->fresh()->head_name);
    }
}
