<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\Disposition;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\User;
use App\Services\ServiceSla;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Dashboard per role: profil berbeda, KPI tertaut ke daftar terfilter yang BISA dibuka pengguna,
 * SLA dihitung dari database, panel sensitif hanya untuk yang berizin.
 * Ditulis tanpa dapat dijalankan (tidak ada PHP di environment pembuat).
 */
class DashboardRoleTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
    }

    /** @return array<string, array{0:string,1:string}> */
    public static function roles(): array
    {
        return [
            'sekretaris' => ['sekdes@penambangan.test', 'sekretariat'],
            'administrasi' => ['administrasi@penambangan.test', 'sekretariat'],
            'pelayanan' => ['staff@penambangan.test', 'pelayanan'],
            'operator database' => ['database@penambangan.test', 'database'],
            'pembangunan' => ['pembangunan@penambangan.test', 'pembangunan'],
            'keuangan' => ['keuangan@penambangan.test', 'keuangan'],
            'berita' => ['berita@penambangan.test', 'berita'],
            'admin sistem' => ['admin@penambangan.test', 'sistem'],
            'ppid' => ['ppid@penambangan.test', 'ppid'],
        ];
    }

    private function letter(string $status, int $daysAgo): LetterRequest
    {
        $this->seq++;

        return LetterRequest::create([
            'request_number' => 'SRT-UJI-'.$this->seq, 'letter_type_id' => LetterType::firstOrFail()->id,
            'nik' => '99'.sprintf('%014d', 90000000000000 + $this->seq), 'applicant_name' => 'Pemohon '.$this->seq,
            'phone_number' => '0800000000', 'status' => $status, 'submitted_at' => now()->subDays($daysAgo),
        ]);
    }

    private function complaint(string $status): Complaint
    {
        $this->seq++;

        return Complaint::create([
            'complaint_number' => 'PGD-UJI-'.$this->seq, 'subject' => 'Aduan '.$this->seq, 'description' => 'Uraian aduan uji',
            'status' => $status, 'submitted_at' => now(),
        ]);
    }

    // ------------------------------------------------------------ profil per role

    #[DataProvider('roles')]
    public function test_each_role_gets_its_own_dashboard_profile(string $email, string $key): void
    {
        $this->loginAs($email);

        $this->get(route('staff.dashboard'))->assertOk()
            ->assertViewHas('profile', fn ($p) => $p['key'] === $key && $p['kpis'] !== [] && $p['quick'] !== []);
    }

    #[DataProvider('roles')]
    public function test_every_link_shown_on_the_dashboard_opens_for_the_user_who_sees_it(string $email): void
    {
        $this->loginAs($email);
        $profile = $this->get(route('staff.dashboard'))->viewData('profile');

        $links = array_merge(array_column($profile['kpis'], 'href'), array_column($profile['quick'], 'href'));
        $this->assertNotEmpty($links);

        foreach (array_unique($links) as $href) {
            $this->get($href)->assertOk(); // bukan 403/404/500: tidak ada tombol yang menuju halaman terlarang atau rusak
        }
    }

    public function test_profiles_are_really_different_not_just_renamed(): void
    {
        $labels = function (string $email): array {
            $this->loginAs($email);

            return array_column($this->get(route('staff.dashboard'))->viewData('profile')['kpis'], 'label');
        };

        $pelayanan = $labels('staff@penambangan.test');
        $database = $labels('database@penambangan.test');
        $berita = $labels('berita@penambangan.test');
        $keuangan = $labels('keuangan@penambangan.test');

        $this->assertContains('Melewati SLA', $pelayanan);
        $this->assertContains('Potensi duplikat', $database);
        $this->assertContains('Berita draft', $berita);
        $this->assertContains('Realisasi anggaran', $keuangan);

        $this->assertNotContains('Melewati SLA', $database);
        $this->assertNotContains('Potensi duplikat', $pelayanan);
        $this->assertNotContains('Realisasi anggaran', $berita);
        $this->assertNotSame($pelayanan, $database);
    }

    public function test_kpis_without_permission_are_hidden_and_not_even_computed(): void
    {
        $this->loginAs('berita@penambangan.test'); // tanpa resident.view / monitoring

        DB::enableQueryLog();
        $this->get(route('staff.dashboard'))->assertOk()->assertDontSee('Peringatan dokumen'); // tanpa document.view
        $queries = collect(DB::getQueryLog())->pluck('query')->implode("\n");

        $this->assertStringNotContainsString('"residents"', str_replace('`', '"', $queries));
        $this->assertStringNotContainsString('"village_programs"', str_replace('`', '"', $queries));
    }

    public function test_my_tasks_list_only_my_open_dispositions(): void
    {
        $me = $this->loginAs('administrasi@penambangan.test');
        $sekdes = User::where('email', 'sekdes@penambangan.test')->firstOrFail();

        $make = fn (array $o) => Disposition::create($o + [
            'disposition_number' => 'DSP-UJI-'.++$this->seq, 'from_user_id' => $sekdes->id, 'to_user_id' => $me->id, 'status' => 'pending',
        ]);
        $make(['subject' => 'Tugas Terbuka Saya', 'due_date' => now()->subDay()->toDateString()]);
        $make(['subject' => 'Tugas Sudah Selesai', 'status' => 'done']);
        $make(['subject' => 'Tugas Milik Orang Lain', 'to_user_id' => $sekdes->id, 'from_user_id' => $me->id]);

        $this->get(route('staff.dashboard'))->assertOk()
            ->assertSee('Tugas Terbuka Saya')->assertSee('Terlambat')
            ->assertDontSee('Tugas Sudah Selesai')->assertDontSee('Tugas Milik Orang Lain');
    }

    // ------------------------------------------------------------ SLA & filter

    public function test_sla_counts_only_running_requests_past_their_processing_days(): void
    {
        LetterType::query()->update(['processing_days' => 3]);

        $overdueA = $this->letter('processing', 5);
        $overdueB = $this->letter('verified', 10);
        $this->letter('needs_revision', 10); // jam SLA berhenti: waktu tunggu ada pada pemohon
        $this->letter('submitted', 1);       // masih dalam batas
        $this->letter('approved', 2);        // masih dalam batas
        $this->letter('completed', 30);      // selesai: tidak dihitung
        $this->letter('rejected', 30);       // ditolak: tidak dihitung

        $sla = app(ServiceSla::class);

        $this->assertSame(2, $sla->overdueCount());
        $this->assertEqualsCanonicalizing([$overdueA->id, $overdueB->id], $sla->overdueIds()->all());
    }

    public function test_service_list_filters_open_and_overdue(): void
    {
        LetterType::query()->update(['processing_days' => 3]);
        $this->letter('processing', 5);
        $this->letter('submitted', 1);
        $this->letter('completed', 30);
        $this->loginAs('staff@penambangan.test');

        $count = fn (array $q) => $this->get(route('staff.pelayanan.index', $q))->assertOk()->viewData('letterRequests')->total();

        $this->assertSame(3, $count([]));
        $this->assertSame(2, $count(['status' => 'open']));
        $this->assertSame(1, $count(['sla' => 'overdue']));
        $this->assertSame(1, $count(['status' => 'completed']));
        $this->get(route('staff.pelayanan.index', ['status' => ['x'], 'q' => ['y']]))->assertOk(); // parameter array tidak menjatuhkan halaman
    }

    public function test_complaint_list_filters_unresolved(): void
    {
        foreach (['open', 'in_progress', 'resolved', 'closed'] as $status) {
            $this->complaint($status);
        }
        $this->loginAs('staff@penambangan.test');

        $count = fn (array $q) => $this->get(route('staff.kantor.pengaduan.index', $q))->assertOk()->viewData('complaints')->total();

        $this->assertSame(4, $count([]));
        $this->assertSame(2, $count(['status' => 'unresolved']));
        $this->assertSame(1, $count(['status' => 'resolved']));
        $this->get(route('staff.kantor.pengaduan.index', ['status' => ['x'], 'category' => ['z']]))->assertOk();
    }

    // ------------------------------------------------------------ dashboard Kades

    public function test_kades_cards_open_the_matching_filtered_lists(): void
    {
        LetterType::query()->update(['processing_days' => 3]);
        $this->letter('processing', 6);
        $this->complaint('open');
        $this->loginAs('kades@penambangan.test');

        $response = $this->get(route('kades.dashboard'))->assertOk()
            ->assertViewHas('kpis', fn ($k) => $k['letters_overdue'] === 1 && isset($k['families']));
        $html = $response->getContent();

        $this->assertSame(1, preg_match_all('/<a href="([^"]+)"[^>]*class="stat-card/', $html, $m) ? 1 : 0, 'kartu KPI harus berupa tautan');
        $hrefs = array_map('html_entity_decode', $m[1]);
        $this->assertGreaterThanOrEqual(12, count($hrefs));

        $joined = implode("\n", $hrefs);
        foreach (['status=open', 'status=unresolved', 'sla=overdue', route('staff.database.penduduk.index'), route('staff.database.keluarga.index')] as $needle) {
            $this->assertStringContainsString($needle, $joined, "Kartu Kades dengan tautan {$needle} tidak ditemukan");
        }

        foreach (array_unique($hrefs) as $href) {
            $this->get($href)->assertOk();
        }
    }
}
