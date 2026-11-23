<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\VillageEvent;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Kalender kegiatan: ubah / jadwal ulang / hapus oleh staf & Kepala Desa.
 * Ditulis tanpa dapat dijalankan (tidak ada PHP di environment pembuat); jalankan `php artisan test --filter=KalenderKegiatan`.
 */
class KalenderKegiatanTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
    }

    // ------------------------------------------------------------ helper

    private function event(array $o = []): VillageEvent
    {
        $this->seq++;

        return VillageEvent::create($o + [
            'title' => 'Kegiatan Uji '.$this->seq, 'slug' => 'kegiatan-uji-'.$this->seq, 'location' => 'Balai Desa', 'category' => 'Rapat',
            'start_at' => now()->addDays(3)->setTime(9, 0), 'end_at' => now()->addDays(3)->setTime(11, 0), 'is_public' => true,
            'created_by' => User::where('email', 'administrasi@penambangan.test')->value('id'),
        ]);
    }

    /** Payload form yang IDENTIK dengan nilai kegiatan saat ini (dasar untuk perubahan satu-dua field). */
    private function payloadFor(VillageEvent $event, array $o = []): array
    {
        return $o + [
            'title' => $event->title, 'description' => $event->description ?? '', 'location' => $event->location ?? '', 'category' => $event->category ?? '',
            'start_at' => $event->start_at->format('Y-m-d\TH:i'), 'end_at' => $event->end_at?->format('Y-m-d\TH:i') ?? '',
            'is_public' => $event->is_public ? '1' : '0',
        ];
    }

    private function indexUrl(\DateTimeInterface $date): string
    {
        return route('staff.kantor.kalender.index', ['month' => (int) $date->format('n'), 'year' => (int) $date->format('Y')]);
    }

    /** @return array<string, array{0:string}> */
    public static function staffAccounts(): array
    {
        $out = [];
        foreach (['kades', 'sekdes', 'admin', 'administrasi', 'staff', 'database', 'pembangunan', 'keuangan', 'berita', 'ppid'] as $account) {
            $out[$account] = [$account.'@penambangan.test'];
        }

        return $out;
    }

    // ------------------------------------------------------------ akses

    #[DataProvider('staffAccounts')]
    public function test_every_staff_role_and_kades_may_change_the_schedule(string $email): void
    {
        $user = $this->loginAs($email);
        $event = $this->event();

        $this->get(route('staff.kantor.kalender.edit', $event))->assertOk();
        $this->put(route('staff.kantor.kalender.update', $event), $this->payloadFor($event, ['location' => 'Lokasi dari '.$email]))->assertSessionDoesntHaveErrors();

        $fresh = $event->fresh();
        $this->assertSame('Lokasi dari '.$email, $fresh->location);
        $this->assertSame($user->id, $fresh->updated_by);

        $this->delete(route('staff.kantor.kalender.destroy', $event))->assertRedirect();
        $this->assertDatabaseMissing('village_events', ['id' => $event->id]);
    }

    public function test_guests_cannot_edit_update_or_delete(): void
    {
        $event = $this->event();

        $this->get(route('staff.kantor.kalender.edit', $event))->assertRedirect();
        $this->put(route('staff.kantor.kalender.update', $event), $this->payloadFor($event, ['title' => 'Diretas']))->assertRedirect();
        $this->delete(route('staff.kantor.kalender.destroy', $event))->assertRedirect();

        $this->assertSame($event->title, $event->fresh()->title);
        $this->assertDatabaseHas('village_events', ['id' => $event->id]);
    }

    public function test_citizens_cannot_reach_the_staff_calendar(): void
    {
        $event = $this->event();
        $warga = User::create(['name' => 'Warga', 'email' => 'warga.kal@penambangan.test', 'password' => \Illuminate\Support\Facades\Hash::make('x'), 'role' => 'warga']);
        $this->actingAs($warga);

        $this->get(route('staff.kantor.kalender.edit', $event))->assertRedirect();
        $this->delete(route('staff.kantor.kalender.destroy', $event))->assertRedirect();
        $this->assertDatabaseHas('village_events', ['id' => $event->id]);
    }

    public function test_deleting_requires_the_delete_method_and_missing_events_are_404(): void
    {
        $event = $this->event();
        $this->loginAs('sekdes@penambangan.test');

        $this->get(route('staff.kantor.kalender.destroy', $event))->assertStatus(405);   // URL yang sama hanya menerima PUT/DELETE, tidak GET
        $this->get(route('staff.kantor.kalender.edit', 999999))->assertNotFound();
        $this->put(route('staff.kantor.kalender.update', 999999), [])->assertNotFound();
        $this->delete(route('staff.kantor.kalender.destroy', 999999))->assertNotFound();
        $this->assertDatabaseHas('village_events', ['id' => $event->id]);
    }

    // ------------------------------------------------------------ form ubah

    public function test_edit_form_is_prefilled_and_keeps_a_legacy_category(): void
    {
        $this->loginAs('sekdes@penambangan.test');
        $event = $this->event(['title' => 'Rapat Lama', 'category' => 'Kategori Khusus Lama', 'location' => 'Aula', 'description' => 'Uraian lama', 'is_public' => true]);

        $response = $this->get(route('staff.kantor.kalender.edit', $event))->assertOk()
            ->assertSee('value="Rapat Lama"', false)
            ->assertSee('value="Kategori Khusus Lama"', false)          // kategori lama TIDAK hilang walau di luar daftar saran
            ->assertSee('value="Aula"', false)
            ->assertSee('Uraian lama')
            ->assertSee('value="'.$event->start_at->format('Y-m-d\TH:i').'"', false)
            ->assertSee('value="'.$event->end_at->format('Y-m-d\TH:i').'"', false)
            ->assertSee('name="is_public" value="1" checked', false)
            ->assertSee('Hapus kegiatan');

        $this->assertTrue($response->viewData('categories')->contains('Kategori Khusus Lama'));
        $this->assertTrue($response->viewData('categories')->contains('Rapat'));
    }

    public function test_internal_event_form_leaves_the_public_box_unchecked(): void
    {
        $this->loginAs('sekdes@penambangan.test');
        $event = $this->event(['is_public' => false]);

        $this->get(route('staff.kantor.kalender.edit', $event))->assertOk()
            ->assertDontSee('name="is_public" value="1" checked', false)->assertDontSee('langsung terlihat warga');
    }

    public function test_category_suggestions_are_unique_ignoring_case(): void
    {
        $this->loginAs('sekdes@penambangan.test');
        $this->event(['category' => 'rapat']);
        $this->event(['category' => 'RAPAT']);

        $names = $this->get(route('staff.kantor.kalender.create'))->assertOk()->viewData('categories')->map(fn ($c) => mb_strtolower($c));

        $this->assertSame(1, $names->filter(fn ($c) => $c === 'rapat')->count());
    }

    // ------------------------------------------------------------ ubah & jadwal ulang

    public function test_update_changes_the_event_and_records_who_and_what(): void
    {
        $user = $this->loginAs('sekdes@penambangan.test');
        $event = $this->event(['title' => 'Rapat Awal', 'location' => 'Balai Desa']);
        $creator = $event->created_by;
        $slug = $event->slug;

        $this->put(route('staff.kantor.kalender.update', $event), $this->payloadFor($event, ['title' => 'Rapat Diubah', 'location' => 'Kantor Desa']))
            ->assertRedirect($this->indexUrl($event->start_at))
            ->assertSessionHas('success');

        $fresh = $event->fresh();
        $this->assertSame('Rapat Diubah', $fresh->title);
        $this->assertSame('Kantor Desa', $fresh->location);
        $this->assertSame($user->id, $fresh->updated_by);
        $this->assertSame($creator, $fresh->created_by);          // pembuat awal tidak berubah
        $this->assertSame($slug, $fresh->slug);                   // slug stabil

        $log = AuditLog::where('module', 'kalender')->where('action', 'update')->firstOrFail();
        $this->assertSame((string) $event->id, $log->record_id);
        $this->assertSame('Mengubah kegiatan "Rapat Diubah"', $log->description);
        $this->assertSame(['dari' => 'Rapat Awal', 'menjadi' => 'Rapat Diubah'], $log->metadata['changes']['title']);
        $this->assertSame(['dari' => 'Balai Desa', 'menjadi' => 'Kantor Desa'], $log->metadata['changes']['location']);
        $this->assertArrayNotHasKey('start_at', $log->metadata['changes']);
        $this->assertArrayNotHasKey('updated_by', $log->metadata['changes']);
    }

    public function test_rescheduling_moves_the_event_to_its_new_month_and_is_audited_as_such(): void
    {
        $this->loginAs('kades@penambangan.test');
        $event = $this->event(['title' => 'Musyawarah Dusun']);
        $newStart = now()->addMonths(2)->setTime(14, 30);

        $response = $this->put(route('staff.kantor.kalender.update', $event), $this->payloadFor($event, [
            'start_at' => $newStart->format('Y-m-d\TH:i'), 'end_at' => $newStart->copy()->addHours(2)->format('Y-m-d\TH:i'),
        ]));

        $response->assertRedirect($this->indexUrl($newStart));
        $this->assertStringContainsString('dipindahkan dari', (string) session('success'));

        $fresh = $event->fresh();
        $this->assertTrue($fresh->start_at->equalTo($newStart->copy()->setSecond(0)));
        $this->assertTrue($fresh->end_at->equalTo($newStart->copy()->addHours(2)->setSecond(0)));

        $log = AuditLog::where('module', 'kalender')->where('action', 'update')->firstOrFail();
        $this->assertStringStartsWith('Menjadwal ulang kegiatan', $log->description);
        $this->assertArrayHasKey('start_at', $log->metadata['changes']);
        $this->assertArrayHasKey('end_at', $log->metadata['changes']);

        $this->get($this->indexUrl($newStart))->assertOk()->assertSee('Musyawarah Dusun');
        $this->get($this->indexUrl(now()->addDays(3)))->assertOk()->assertDontSee('Musyawarah Dusun');
    }

    public function test_clearing_optional_fields_is_saved_and_audited(): void
    {
        $this->loginAs('sekdes@penambangan.test');
        $event = $this->event(['description' => 'Akan dihapus', 'location' => 'Aula', 'category' => 'Rapat']);

        $this->put(route('staff.kantor.kalender.update', $event), $this->payloadFor($event, ['description' => '', 'location' => '', 'category' => '', 'end_at' => '']))
            ->assertSessionDoesntHaveErrors();

        $fresh = $event->fresh();
        $this->assertNull($fresh->description);
        $this->assertNull($fresh->location);
        $this->assertNull($fresh->category);
        $this->assertNull($fresh->end_at);
        $changes = AuditLog::where('module', 'kalender')->where('action', 'update')->firstOrFail()->metadata['changes'];
        $this->assertSame(['dari' => 'Aula', 'menjadi' => null], $changes['location']);
        $this->assertNull($changes['end_at']['menjadi']);
    }

    public function test_saving_without_real_changes_is_a_noop(): void
    {
        $this->loginAs('sekdes@penambangan.test');
        $event = $this->event();
        $updatedAt = $event->fresh()->updated_at;   // nilai dari DB (objek di memori memuat mikrodetik yang tidak disimpan DB)

        $this->put(route('staff.kantor.kalender.update', $event), $this->payloadFor($event))
            ->assertRedirect($this->indexUrl($event->start_at))->assertSessionHas('info');

        $fresh = $event->fresh();
        $this->assertNull($fresh->updated_by);                    // tidak menandai "diubah" padahal tidak berubah
        $this->assertTrue($updatedAt->equalTo($fresh->updated_at));
        $this->assertDatabaseMissing('audit_logs', ['module' => 'kalender', 'action' => 'update']);
    }

    public function test_request_cannot_overwrite_slug_creator_or_updater(): void
    {
        $user = $this->loginAs('sekdes@penambangan.test');
        $other = User::where('email', 'kades@penambangan.test')->value('id');
        $event = $this->event();
        $creator = $event->created_by;
        $slug = $event->slug;

        $this->put(route('staff.kantor.kalender.update', $event), $this->payloadFor($event, [
            'title' => 'Judul Sah', 'slug' => 'slug-diretas', 'created_by' => $other, 'updated_by' => $other, 'id' => 999,
        ]));

        $fresh = $event->fresh();
        $this->assertSame('Judul Sah', $fresh->title);
        $this->assertSame($slug, $fresh->slug);
        $this->assertSame($creator, $fresh->created_by);
        $this->assertSame($user->id, $fresh->updated_by);         // diisi dari pengguna yang login, bukan dari request
        $this->assertSame($event->id, $fresh->id);
    }

    public function test_unchecking_public_makes_the_event_internal(): void
    {
        $this->loginAs('sekdes@penambangan.test');
        $event = $this->event(['is_public' => true]);

        $this->put(route('staff.kantor.kalender.update', $event), $this->payloadFor($event, ['is_public' => '0']));
        $this->assertFalse($event->fresh()->is_public);

        $this->put(route('staff.kantor.kalender.update', $event), $this->payloadFor($event->fresh(), ['is_public' => '1']));
        $this->assertTrue($event->fresh()->is_public);

        $log = AuditLog::where('module', 'kalender')->where('action', 'update')->latest('id')->firstOrFail();
        $this->assertSame(['dari' => 'Internal', 'menjadi' => 'Publik'], $log->metadata['changes']['is_public']);
    }

    // ------------------------------------------------------------ validasi

    public function test_update_validation_rejects_bad_input_and_leaves_the_event_untouched(): void
    {
        $this->loginAs('sekdes@penambangan.test');
        $event = $this->event(['title' => 'Tetap Sama']);
        $put = fn (array $o) => $this->put(route('staff.kantor.kalender.update', $event), $this->payloadFor($event, $o));

        $put(['title' => ''])->assertSessionHasErrors('title');
        $put(['title' => str_repeat('x', 256)])->assertSessionHasErrors('title');
        $put(['start_at' => ''])->assertSessionHasErrors('start_at');
        $put(['start_at' => 'bukan-tanggal'])->assertSessionHasErrors('start_at');
        $put(['start_at' => '3000-01-01T09:00', 'end_at' => ''])->assertSessionHasErrors('start_at');
        $put(['start_at' => '1990-01-01T09:00', 'end_at' => ''])->assertSessionHasErrors('start_at');
        $put(['end_at' => $event->start_at->copy()->subHour()->format('Y-m-d\TH:i')])->assertSessionHasErrors('end_at');
        $put(['description' => str_repeat('x', 5001)])->assertSessionHasErrors('description');
        $put(['category' => str_repeat('x', 101)])->assertSessionHasErrors('category');
        $put(['location' => str_repeat('x', 256)])->assertSessionHasErrors('location');

        $fresh = $event->fresh();
        $this->assertSame('Tetap Sama', $fresh->title);
        $this->assertTrue($fresh->start_at->equalTo($event->start_at));
        $this->assertDatabaseMissing('audit_logs', ['module' => 'kalender', 'action' => 'update']);
    }

    public function test_end_before_start_has_a_clear_message(): void
    {
        $this->loginAs('sekdes@penambangan.test');
        $event = $this->event();

        $this->from(route('staff.kantor.kalender.edit', $event))
            ->put(route('staff.kantor.kalender.update', $event), $this->payloadFor($event, ['end_at' => $event->start_at->copy()->subDay()->format('Y-m-d\TH:i')]))
            ->assertRedirect(route('staff.kantor.kalender.edit', $event));

        $this->get(route('staff.kantor.kalender.edit', $event))->assertSee('Waktu selesai tidak boleh sebelum waktu mulai.');
    }

    public function test_old_input_is_kept_after_a_validation_error(): void
    {
        $this->loginAs('sekdes@penambangan.test');
        $event = $this->event();

        $this->from(route('staff.kantor.kalender.edit', $event))
            ->put(route('staff.kantor.kalender.update', $event), $this->payloadFor($event, ['title' => '', 'location' => 'Lokasi yang diketik']));

        $this->get(route('staff.kantor.kalender.edit', $event))->assertSee('value="Lokasi yang diketik"', false);
    }

    // ------------------------------------------------------------ hapus

    public function test_delete_removes_the_event_and_keeps_a_snapshot_in_the_audit_log(): void
    {
        $this->loginAs('sekdes@penambangan.test');
        $event = $this->event(['title' => 'Kegiatan Dibatalkan', 'location' => 'Aula Desa', 'category' => 'Rapat', 'is_public' => true]);
        $start = $event->start_at;

        $this->delete(route('staff.kantor.kalender.destroy', $event))
            ->assertRedirect($this->indexUrl($start))->assertSessionHas('success');

        $this->assertDatabaseMissing('village_events', ['id' => $event->id]);

        $log = AuditLog::where('module', 'kalender')->where('action', 'delete')->firstOrFail();
        $this->assertSame((string) $event->id, $log->record_id);
        $this->assertSame('Menghapus kegiatan "Kegiatan Dibatalkan"', $log->description);
        $this->assertSame('Kegiatan Dibatalkan', $log->metadata['snapshot']['title']);
        $this->assertSame('Aula Desa', $log->metadata['snapshot']['location']);
        $this->assertTrue($log->metadata['snapshot']['is_public']);

        $this->delete(route('staff.kantor.kalender.destroy', $event))->assertNotFound();    // sudah terhapus
    }

    public function test_deleting_one_event_does_not_touch_the_others(): void
    {
        $this->loginAs('sekdes@penambangan.test');
        $a = $this->event(['title' => 'Kegiatan A']);
        $b = $this->event(['title' => 'Kegiatan B']);

        $this->delete(route('staff.kantor.kalender.destroy', $a));

        $this->assertDatabaseMissing('village_events', ['id' => $a->id]);
        $this->assertDatabaseHas('village_events', ['id' => $b->id, 'title' => 'Kegiatan B']);
    }

    // ------------------------------------------------------------ dampak ke bagian lain

    public function test_changes_are_visible_immediately_in_the_public_agenda(): void
    {
        $this->loginAs('sekdes@penambangan.test');
        $event = $this->event(['title' => 'Rapat Awal Publik', 'is_public' => true]);
        $month = $event->start_at->format('Y-m');
        $agenda = fn () => $this->get(route('public.agenda', ['bulan' => $month]));

        // Setelah menyimpan, browser mengikuti redirect ke halaman staf sehingga pesan flash
        // ("Kegiatan "..." diperbarui.") sudah terpakai. Test tidak mengikuti redirect, jadi pesan
        // itu akan ikut tampil di halaman publik berikutnya dan mengacaukan assertDontSee.
        $settle = fn () => $this->get(route('staff.kantor.kalender.index'))->assertOk();

        $agenda()->assertOk()->assertSee('Rapat Awal Publik');

        $this->put(route('staff.kantor.kalender.update', $event), $this->payloadFor($event, ['title' => 'Rapat Sudah Diubah']));
        $settle();
        $agenda()->assertOk()->assertSee('Rapat Sudah Diubah')->assertDontSee('Rapat Awal Publik');

        $this->put(route('staff.kantor.kalender.update', $event), $this->payloadFor($event->fresh(), ['is_public' => '0']));
        $settle();
        $agenda()->assertOk()->assertDontSee('Rapat Sudah Diubah');                        // jadi internal: hilang dari warga

        $this->put(route('staff.kantor.kalender.update', $event), $this->payloadFor($event->fresh(), ['is_public' => '1']));
        $this->delete(route('staff.kantor.kalender.destroy', $event));
        $settle();
        $agenda()->assertOk()->assertDontSee('Rapat Sudah Diubah');                        // dihapus: hilang dari warga
    }

    public function test_public_agenda_does_not_print_empty_location_or_category_chips(): void
    {
        $this->loginAs('sekdes@penambangan.test');
        $event = $this->event(['title' => 'Tanpa Detail', 'location' => 'Lokasi Rahasia Uji', 'category' => 'Kategori Rahasia Uji']);
        $this->put(route('staff.kantor.kalender.update', $event), $this->payloadFor($event, ['location' => '', 'category' => '']));

        $html = $this->get(route('public.agenda', ['bulan' => $event->start_at->format('Y-m')]))->assertOk()->assertSee('Tanpa Detail')->getContent();

        $this->assertStringNotContainsString('Lokasi Rahasia Uji', $html);
        $this->assertStringNotContainsString('Kategori Rahasia Uji', $html);
        $this->assertStringNotContainsString('<span class="chip"></span>', $html);
    }

    public function test_global_search_follows_the_new_title(): void
    {
        $this->loginAs('sekdes@penambangan.test');
        $event = $this->event(['title' => 'Gotong Royong Lama']);

        $this->put(route('staff.kantor.kalender.update', $event), $this->payloadFor($event, ['title' => 'Kerja Bakti Baru']));

        $groups = fn (string $q) => collect($this->getJson(route('staff.search', ['q' => $q]))->json('groups'))->keyBy('key');
        $this->assertSame('Kerja Bakti Baru', $groups('kerja bakti')['agenda']['items'][0]['title']);
        $this->assertArrayNotHasKey('agenda', $groups('gotong royong lama')->all());
    }

    public function test_dashboard_agenda_kpi_follows_a_reschedule(): void
    {
        $this->loginAs('sekdes@penambangan.test');
        $event = $this->event(['start_at' => now()->addDays(2)->setTime(9, 0), 'end_at' => null]);
        $kpi = fn () => collect($this->get(route('staff.dashboard'))->assertOk()->viewData('profile')['kpis'])->firstWhere('label', 'Agenda 7 hari ke depan')['value'];

        $this->assertSame(1, $kpi());

        $this->put(route('staff.kantor.kalender.update', $event), $this->payloadFor($event, ['start_at' => now()->addDays(30)->setTime(9, 0)->format('Y-m-d\TH:i')]));

        $this->assertSame(0, $kpi());
    }

    public function test_kades_dashboard_links_each_upcoming_event_to_its_edit_form(): void
    {
        $event = $this->event(['title' => 'Agenda Untuk Kades', 'start_at' => now()->addDay()->setTime(10, 0), 'end_at' => null]);
        $this->loginAs('kades@penambangan.test');

        $this->get(route('kades.dashboard'))->assertOk()
            ->assertSee('Agenda Untuk Kades')
            ->assertSee(route('staff.kantor.kalender.edit', $event), false)
            ->assertSee(route('staff.kantor.kalender.index'), false);
    }

    // ------------------------------------------------------------ daftar

    public function test_index_shows_controls_last_editor_and_handles_odd_months(): void
    {
        $user = $this->loginAs('sekdes@penambangan.test');
        $event = $this->event(['title' => 'Kegiatan Dengan Kontrol']);
        $this->put(route('staff.kantor.kalender.update', $event), $this->payloadFor($event, ['location' => 'Lokasi Diubah']));

        $this->get($this->indexUrl($event->start_at))->assertOk()
            ->assertSee('Kegiatan Dengan Kontrol')
            ->assertSee(route('staff.kantor.kalender.edit', $event), false)
            ->assertSee('Ya, hapus')
            ->assertSee('Diubah oleh '.$user->name);

        foreach ([['month' => 13, 'year' => 2026], ['month' => 0, 'year' => 2026], ['month' => 5, 'year' => 99999], ['month' => 'abc', 'year' => 'xyz'], ['month' => ['1'], 'year' => ['2']]] as $q) {
            $this->get(route('staff.kantor.kalender.index', $q))->assertOk();                  // bulan/tahun dibatasi, tidak jatuh
        }
    }

    public function test_adding_an_event_still_works_audits_and_accepts_a_free_text_category(): void
    {
        $user = $this->loginAs('administrasi@penambangan.test');
        $start = now()->addDays(10)->setTime(8, 0);

        $this->post(route('staff.kantor.kalender.store'), [
            'title' => 'Kegiatan Baru', 'start_at' => $start->format('Y-m-d\TH:i'), 'location' => 'Balai Desa', 'category' => 'Kategori Baru Bebas', 'is_public' => '1',
        ])->assertRedirect($this->indexUrl($start))->assertSessionHas('success');

        $event = VillageEvent::where('title', 'Kegiatan Baru')->firstOrFail();
        $this->assertSame('Kategori Baru Bebas', $event->category);
        $this->assertSame($user->id, $event->created_by);
        $this->assertNull($event->updated_by);
        $this->assertTrue($event->is_public);
        $this->assertNotEmpty($event->slug);
        $this->assertDatabaseHas('audit_logs', ['module' => 'kalender', 'action' => 'create', 'record_id' => (string) $event->id]);

        $this->get(route('staff.kantor.kalender.create'))->assertOk()->assertViewHas('categories', fn ($c) => $c->contains('Kategori Baru Bebas'));
        $this->post(route('staff.kantor.kalender.store'), ['title' => '', 'start_at' => ''])->assertSessionHasErrors(['title', 'start_at']);
    }

    public function test_every_seeded_event_can_be_opened_and_resaved_without_losing_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->loginAs('kades@penambangan.test');

        $events = VillageEvent::all();
        $this->assertGreaterThanOrEqual(10, $events->count());

        foreach ($events as $event) {
            $this->get(route('staff.kantor.kalender.edit', $event))->assertOk()
                ->assertSee('value="'.e($event->category).'"', false)       // kategori seeder ("Posyandu", "Gotong Royong", …) tampil di form
                ->assertSee('value="'.e($event->title).'"', false);

            $this->put(route('staff.kantor.kalender.update', $event), $this->payloadFor($event))->assertSessionDoesntHaveErrors();

            $fresh = $event->fresh();
            $this->assertSame($event->category, $fresh->category, "kategori {$event->title} berubah saat disimpan ulang");
            $this->assertSame($event->title, $fresh->title);
            $this->assertSame($event->location, $fresh->location);
            $this->assertSame($event->is_public, $fresh->is_public);
            $this->assertSame($event->description, $fresh->description);
            $this->assertTrue($event->start_at->equalTo($fresh->start_at), "waktu mulai {$event->title} bergeser");
        }
    }
}
