<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\Resident;
use App\Services\DataQualityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pemeriksaan kualitas data & ringkasan: angka harus berasal dari database. */
class DatabaseDesaQualityTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
    }

    private function family(array $o = []): Family
    {
        $this->seq++;

        return Family::create($o + ['no_kk' => '99'.sprintf('%014d', 70000000000000 + $this->seq), 'head_name' => 'Kepala '.$this->seq, 'rt' => '01', 'rw' => '01', 'dusun' => 'Dusun A']);
    }

    private function resident(Family $family, array $o = []): Resident
    {
        $this->seq++;

        return Resident::create($o + [
            'family_id' => $family->id, 'nik' => '99'.sprintf('%014d', 80000000000000 + $this->seq), 'name' => 'Warga '.$this->seq,
            'gender' => 'L', 'birth_place' => 'Sidoarjo', 'birth_date' => '1990-01-01', 'religion' => 'Islam', 'education' => 'SMA/Sederajat',
            'occupation' => 'Petani', 'marital_status' => 'Kawin', 'family_relation' => 'Anak', 'rt' => $family->rt, 'rw' => $family->rw,
            'dusun' => $family->dusun, 'is_active' => true,
        ]);
    }

    public function test_summary_is_computed_from_the_database(): void
    {
        $f1 = $this->family();
        $f2 = $this->family(['dusun' => 'Dusun B', 'rt' => '02', 'rw' => '02']);
        $this->resident($f1, ['family_relation' => 'Kepala Keluarga', 'data_status' => 'verified']);
        $this->resident($f1, ['occupation' => null]);                                   // tidak lengkap
        $this->resident($f2, ['name' => 'Kembar', 'birth_date' => '2000-02-02']);        // duplikat 1/2
        $this->resident($f1, ['name' => 'kembar', 'birth_date' => '2000-02-02']);        // duplikat 2/2 (huruf kecil)
        $this->resident($f2, ['is_active' => false, 'archived_at' => now()]);            // arsip: tidak ikut

        $s = app(DataQualityService::class)->summary();

        $this->assertSame(4, $s['residents']);
        $this->assertSame(2, $s['families']);
        $this->assertSame(2, $s['dusun']);
        $this->assertSame(2, $s['rtrw']);
        $this->assertSame(3, $s['complete']);
        $this->assertSame(1, $s['incomplete']);
        $this->assertSame(2, $s['duplicates']);
        $this->assertSame(1, $s['verified']);
        $this->assertSame(3, $s['needs_verification']);
        $this->assertSame(1, $s['archived']);
        $this->assertSame(1, $s['families_without_head']); // f2 tanpa kepala keluarga
    }

    public function test_archived_residents_are_excluded_from_duplicates_and_stats(): void
    {
        $f = $this->family();
        $this->resident($f, ['name' => 'Sama', 'birth_date' => '1999-09-09']);
        $this->resident($f, ['name' => 'Sama', 'birth_date' => '1999-09-09', 'is_active' => false]);

        $this->assertSame(0, app(DataQualityService::class)->summary()['duplicates']);
        $this->assertSame([], app(DataQualityService::class)->duplicateGroups());
    }

    public function test_duplicate_groups_list_all_members(): void
    {
        $f = $this->family();
        $a = $this->resident($f, ['name' => 'Siti Aminah', 'birth_date' => '1985-03-03', 'gender' => 'P']);
        $b = $this->resident($f, ['name' => 'SITI AMINAH', 'birth_date' => '1985-03-03', 'gender' => 'P']);
        $this->resident($f, ['name' => 'Siti Aminah', 'birth_date' => '1985-03-03', 'gender' => 'L']); // jenis kelamin beda: bukan duplikat

        $groups = app(DataQualityService::class)->duplicateGroups();

        $this->assertCount(1, $groups);
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $groups[0]['members']->pluck('id')->all());
        $this->assertSame('1985-03-03', $groups[0]['birth_date']);
    }

    public function test_region_mismatch_and_family_checks(): void
    {
        $f = $this->family();
        $this->family();                                    // KK kosong, tanpa anggota
        $this->resident($f, ['rt' => '09']);                // RT berbeda dari KK
        $svc = app(DataQualityService::class);

        $this->assertCount(1, $svc->regionMismatches());
        $this->assertSame(1, $svc->summary()['region_mismatch']);
        $this->assertSame(1, $svc->summary()['families_without_members']);
        $this->assertGreaterThanOrEqual(1, $svc->familiesWithoutHead()->count());
    }

    public function test_empty_strings_count_as_missing_fields(): void
    {
        $f = $this->family();
        $r = $this->resident($f, ['occupation' => '', 'religion' => '   ']);

        $this->assertEqualsCanonicalizing(['Agama', 'Pekerjaan'], $r->missingFields());
        $this->assertSame(1, Resident::incomplete()->count());
        $this->assertSame(0, Resident::complete()->count());
    }

    public function test_quality_and_overview_pages_render_with_findings(): void
    {
        $f = $this->family();
        $this->resident($f, ['occupation' => null, 'name' => 'Warga Kosong']);
        $this->resident($f, ['name' => 'Dobel', 'birth_date' => '1970-07-07']);
        $this->resident($f, ['name' => 'Dobel', 'birth_date' => '1970-07-07']);

        $this->loginAs('database@penambangan.test');

        $this->get(route('staff.database.kualitas'))->assertOk()
            ->assertSee('Warga Kosong')->assertSee('Pekerjaan')->assertSee('Dobel')->assertSee('Potensi duplikat');

        $this->get(route('staff.database.index'))->assertOk()
            ->assertSee('Data demonstrasi')->assertSee('Penduduk aktif')
            ->assertViewHas('stats', fn ($s) => $s['residents'] === 3 && $s['incomplete'] === 1 && $s['duplicates'] === 2);
    }

    public function test_overview_cards_link_to_matching_filters(): void
    {
        $f = $this->family();
        $this->resident($f);
        $this->loginAs('database@penambangan.test');

        $html = $this->get(route('staff.database.index'))->assertOk()->getContent();

        foreach (['quality=complete', 'quality=incomplete', 'quality=duplicate', 'data_status=needs_verification', 'status=archived'] as $query) {
            $this->assertStringContainsString($query, $html, "Kartu dengan filter {$query} tidak ditemukan");
            // setiap tautan kartu benar-benar valid: membuka daftar (200), bukan halaman rusak
            parse_str($query, $params);
            $this->get(route('staff.database.penduduk.index', $params))->assertOk();
        }
    }

    public function test_history_page_lists_only_resident_module_entries(): void
    {
        $this->loginAs('database@penambangan.test');
        $f = $this->family();
        $this->post(route('staff.database.penduduk.store'), [
            'nik' => '9900000000001234', 'name' => 'Tercatat Riwayat', 'gender' => 'L', 'family_id' => $f->id, 'rt' => '01', 'rw' => '01',
        ]);
        \App\Services\AuditLogger::log('create', 'berita', null, 'Entri modul lain yang tidak boleh muncul');

        $this->get(route('staff.database.riwayat'))->assertOk()
            ->assertSee('Menambah penduduk')->assertDontSee('Entri modul lain yang tidak boleh muncul');
        $this->get(route('staff.database.riwayat', ['action' => 'create']))->assertOk()->assertSee('Menambah penduduk');
        $this->get(route('staff.database.riwayat', ['action' => 'archive']))->assertOk()->assertDontSee('Menambah penduduk');
    }
}
