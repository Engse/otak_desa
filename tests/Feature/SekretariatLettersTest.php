<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Disposition;
use App\Models\IncomingLetter;
use App\Models\OutgoingLetter;
use App\Models\StaffRole;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Sekretariat: surat masuk (alur status, disposisi, lampiran privat) dan surat keluar (persetujuan, penomoran, pengiriman).
 * Ditulis tanpa dapat dijalankan (tidak ada PHP di environment pembuat); jalankan pada mesin ber-PHP 8.2+.
 */
class SekretariatLettersTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
    }

    // ------------------------------------------------------------ helper

    private function incoming(array $o = []): IncomingLetter
    {
        $this->seq++;

        return IncomingLetter::create($o + [
            'agenda_number' => IncomingLetter::nextAgendaNumber((int) now()->format('Y')),
            'letter_number' => 'UJI/'.$this->seq, 'sender' => 'Pengirim '.$this->seq, 'subject' => 'Perihal uji '.$this->seq,
            'letter_date' => now()->subDays(2)->toDateString(), 'received_date' => now()->subDay()->toDateString(),
            'priority' => 'normal', 'status' => 'new',
        ]);
    }

    private function outgoing(array $o = []): OutgoingLetter
    {
        $this->seq++;

        return OutgoingLetter::create($o + [
            'destination' => 'Tujuan '.$this->seq, 'subject' => 'Perihal keluar '.$this->seq, 'letter_date' => now()->toDateString(),
            'created_by' => User::where('email', 'administrasi@penambangan.test')->value('id'),
            'approval_status' => 'draft', 'delivery_status' => 'not_sent',
        ]);
    }

    private function incomingPayload(array $o = []): array
    {
        return $o + [
            'letter_number' => 'KEC/045/2026', 'sender' => 'Kecamatan Balongbendo', 'subject' => 'Undangan rapat',
            'letter_date' => now()->subDays(3)->toDateString(), 'received_date' => now()->subDay()->toDateString(),
            'priority' => 'high', 'required_action' => 'Untuk dihadiri',
        ];
    }

    private function viewerOnly(): User
    {
        return User::create([
            'name' => 'Kasi Hanya Lihat', 'email' => 'viewer@penambangan.test', 'password' => Hash::make('password'), 'role' => 'staff',
            'staff_role_id' => StaffRole::where('slug', 'kasi-kesra-pelayanan')->value('id'),
        ]);
    }

    private function openDisposition(IncomingLetter $letter, string $status = 'in_progress'): Disposition
    {
        $this->seq++;

        return Disposition::create([
            'disposition_number' => 'DSP-UJI-'.$this->seq, 'from_user_id' => User::where('email', 'sekdes@penambangan.test')->value('id'),
            'to_user_id' => User::where('email', 'administrasi@penambangan.test')->value('id'),
            'related_type' => IncomingLetter::class, 'related_id' => $letter->id, 'subject' => 'Tugas '.$this->seq, 'status' => $status,
        ]);
    }

    // ------------------------------------------------------------ akses

    /** @return array<string, array{0:string,1:string,2:int}> */
    public static function access(): array
    {
        $out = [];
        foreach ([
            'administrasi@penambangan.test' => 200, 'sekdes@penambangan.test' => 200, 'kades@penambangan.test' => 200,
            'staff@penambangan.test' => 403, 'database@penambangan.test' => 403, 'berita@penambangan.test' => 403,
            'pembangunan@penambangan.test' => 403, 'keuangan@penambangan.test' => 403, 'ppid@penambangan.test' => 403,
        ] as $email => $status) {
            foreach (['staff.sekretariat.masuk.index', 'staff.sekretariat.masuk.create', 'staff.sekretariat.keluar.index', 'staff.sekretariat.keluar.create'] as $route) {
                $out[$email.' -> '.$route] = [$email, $route, $status];
            }
        }

        return $out;
    }

    #[DataProvider('access')]
    public function test_access_matrix(string $email, string $route, int $expected): void
    {
        $this->loginAs($email);

        $this->get(route($route))->assertStatus($expected);
    }

    public function test_view_only_staff_can_read_but_not_change(): void
    {
        $letter = $this->incoming();
        $out = $this->outgoing(['approval_status' => 'submitted']);
        $this->actingAs($this->viewerOnly());

        $this->get(route('staff.sekretariat.masuk.index'))->assertOk();
        $this->get(route('staff.sekretariat.masuk.show', $letter))->assertOk()->assertDontSee('Buat disposisi');
        $this->get(route('staff.sekretariat.masuk.create'))->assertForbidden();
        $this->post(route('staff.sekretariat.masuk.store'), $this->incomingPayload())->assertForbidden();
        $this->patch(route('staff.sekretariat.masuk.transition', $letter), ['status' => 'pending_disposition'])->assertForbidden();
        $this->post(route('staff.sekretariat.keluar.store'), [])->assertForbidden();
        $this->patch(route('staff.sekretariat.keluar.approve', $out))->assertForbidden();
        $this->assertSame('new', $letter->fresh()->status);
        $this->assertSame('submitted', $out->fresh()->approval_status);
    }

    public function test_guests_are_redirected(): void
    {
        $letter = $this->incoming();

        $this->get(route('staff.sekretariat.masuk.index'))->assertRedirect();
        $this->get(route('staff.sekretariat.masuk.attachment', $letter))->assertRedirect();
        $this->get(route('staff.sekretariat.keluar.index'))->assertRedirect();
    }

    // ------------------------------------------------------------ surat masuk: catat & validasi

    public function test_recording_an_incoming_letter_assigns_agenda_number_log_and_audit(): void
    {
        $user = $this->loginAs('administrasi@penambangan.test');
        $year = now()->format('Y');

        $this->post(route('staff.sekretariat.masuk.store'), $this->incomingPayload())->assertSessionDoesntHaveErrors();
        $this->post(route('staff.sekretariat.masuk.store'), $this->incomingPayload(['letter_number' => 'KEC/046/2026']));

        $first = IncomingLetter::where('letter_number', 'KEC/045/2026')->firstOrFail();
        $second = IncomingLetter::where('letter_number', 'KEC/046/2026')->firstOrFail();
        $this->assertSame("SM-{$year}-0001", $first->agenda_number);
        $this->assertSame("SM-{$year}-0002", $second->agenda_number);
        $this->assertSame('new', $first->status);
        $this->assertSame($user->id, $first->created_by);

        $this->assertDatabaseHas('incoming_letter_logs', ['incoming_letter_id' => $first->id, 'from_status' => null, 'to_status' => 'new']);
        $this->assertDatabaseHas('audit_logs', ['module' => 'surat-masuk', 'action' => 'create', 'record_type' => 'IncomingLetter', 'record_id' => (string) $first->id]);
    }

    public function test_incoming_letter_validation(): void
    {
        $this->loginAs('administrasi@penambangan.test');
        $post = fn (array $o) => $this->post(route('staff.sekretariat.masuk.store'), $this->incomingPayload($o));

        $post(['letter_number' => ''])->assertSessionHasErrors('letter_number');
        $post(['sender' => ''])->assertSessionHasErrors('sender');
        $post(['subject' => ''])->assertSessionHasErrors('subject');
        $post(['priority' => 'segera-sekali'])->assertSessionHasErrors('priority');
        $post(['letter_date' => now()->addDay()->toDateString()])->assertSessionHasErrors('letter_date');
        $post(['received_date' => now()->addDay()->toDateString()])->assertSessionHasErrors('received_date');
        $post(['letter_date' => now()->toDateString(), 'received_date' => now()->subDays(2)->toDateString()])->assertSessionHasErrors('received_date'); // diterima sebelum tanggal surat
        $post(['recipient_id' => 99999])->assertSessionHasErrors('recipient_id');
        $post(['subject' => str_repeat('x', 256)])->assertSessionHasErrors('subject');
        $this->assertDatabaseCount('incoming_letters', 0);
    }

    public function test_recipient_must_be_staff_not_a_citizen(): void
    {
        $warga = User::create(['name' => 'Warga', 'email' => 'warga.surat@penambangan.test', 'password' => Hash::make('x'), 'role' => 'warga']);
        $this->loginAs('administrasi@penambangan.test');

        $this->post(route('staff.sekretariat.masuk.store'), $this->incomingPayload(['recipient_id' => $warga->id]))->assertSessionHasErrors('recipient_id');
    }

    public function test_duplicate_letter_number_from_same_sender_is_rejected_but_other_senders_are_allowed(): void
    {
        $this->loginAs('administrasi@penambangan.test');
        $this->post(route('staff.sekretariat.masuk.store'), $this->incomingPayload());

        $this->post(route('staff.sekretariat.masuk.store'), $this->incomingPayload())->assertSessionHasErrors('letter_number');
        $this->post(route('staff.sekretariat.masuk.store'), $this->incomingPayload(['sender' => 'Instansi Lain']))->assertSessionDoesntHaveErrors();
        $this->assertDatabaseCount('incoming_letters', 2);
    }

    // ------------------------------------------------------------ lampiran privat

    public function test_attachment_is_stored_privately_and_downloaded_only_via_authorized_controller(): void
    {
        $this->loginAs('administrasi@penambangan.test');
        $this->post(route('staff.sekretariat.masuk.store'), $this->incomingPayload(['attachment' => UploadedFile::fake()->create('surat-undangan.pdf', 120, 'application/pdf')]))
            ->assertSessionDoesntHaveErrors();

        $letter = IncomingLetter::firstOrFail();
        $this->assertNotNull($letter->attachment_path);
        $this->assertStringStartsWith('letters/incoming/', $letter->attachment_path);
        $this->assertStringNotContainsString('surat-undangan', $letter->attachment_path); // nama acak, bukan nama asli
        $this->assertSame('surat-undangan.pdf', $letter->attachment_name);
        Storage::disk('local')->assertExists($letter->attachment_path);
        Storage::disk('public')->assertMissing($letter->attachment_path);

        $this->get(route('staff.sekretariat.masuk.show', $letter))->assertOk()->assertDontSee($letter->attachment_path)->assertSee('surat-undangan.pdf');
        $this->get(route('staff.sekretariat.masuk.attachment', $letter))->assertOk()->assertDownload('surat-undangan.pdf');
        $this->assertDatabaseHas('audit_logs', ['module' => 'surat-masuk', 'action' => 'download', 'record_id' => (string) $letter->id]);

        $this->loginAs('staff@penambangan.test'); // tanpa mail.view
        $this->get(route('staff.sekretariat.masuk.attachment', $letter))->assertForbidden();
    }

    public function test_attachment_type_and_size_are_validated(): void
    {
        $this->loginAs('administrasi@penambangan.test');
        $post = fn ($file) => $this->post(route('staff.sekretariat.masuk.store'), $this->incomingPayload(['attachment' => $file]));

        $post(UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'))->assertSessionHasErrors('attachment');
        $post(UploadedFile::fake()->create('skrip.php', 1, 'application/x-php'))->assertSessionHasErrors('attachment');
        $post(UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf'))->assertSessionHasErrors('attachment');
        $this->assertDatabaseCount('incoming_letters', 0);
        $this->assertEmpty(Storage::disk('local')->allFiles('letters'));
    }

    public function test_missing_attachment_returns_404_not_a_server_error(): void
    {
        $this->loginAs('administrasi@penambangan.test');
        $letter = $this->incoming();

        $this->get(route('staff.sekretariat.masuk.attachment', $letter))->assertNotFound();
    }

    // ------------------------------------------------------------ alur status

    public function test_transitions_are_validated_in_backend_and_recorded(): void
    {
        $user = $this->loginAs('sekdes@penambangan.test');
        $letter = $this->incoming();
        $patch = fn (string $to) => $this->patch(route('staff.sekretariat.masuk.transition', $letter), ['status' => $to, 'note' => 'uji']);

        $patch('done')->assertSessionHasErrors('status');                 // loncat: tidak boleh
        $patch('archived')->assertSessionHasErrors('status');
        $patch('tidak-dikenal')->assertSessionHasErrors('status');
        $this->assertSame('new', $letter->fresh()->status);

        $patch('pending_disposition')->assertSessionDoesntHaveErrors();
        $this->assertSame('pending_disposition', $letter->fresh()->status);
        $this->assertDatabaseHas('incoming_letter_logs', ['incoming_letter_id' => $letter->id, 'from_status' => 'new', 'to_status' => 'pending_disposition', 'user_id' => $user->id, 'note' => 'uji']);
        $this->assertDatabaseHas('audit_logs', ['module' => 'surat-masuk', 'action' => 'update', 'record_id' => (string) $letter->id]);

        $patch('new')->assertSessionHasErrors('status');                   // mundur: tidak boleh
        $this->assertSame('pending_disposition', $letter->fresh()->status);
    }

    public function test_done_is_blocked_while_dispositions_are_open_and_archived_is_final(): void
    {
        $this->loginAs('sekdes@penambangan.test');
        $letter = $this->incoming(['status' => 'in_progress']);
        $disposition = $this->openDisposition($letter);
        $patch = fn (string $to) => $this->patch(route('staff.sekretariat.masuk.transition', $letter), ['status' => $to]);

        $patch('done')->assertSessionHasErrors('status');
        $this->assertSame('in_progress', $letter->fresh()->status);

        $disposition->update(['status' => 'done']);
        $patch('done')->assertSessionDoesntHaveErrors();
        $patch('archived')->assertSessionDoesntHaveErrors();
        $this->assertSame('archived', $letter->fresh()->status);

        $patch('done')->assertSessionHasErrors('status');                  // diarsipkan = status akhir
        // Hanya transisi yang berhasil tercatat (done, archived); percobaan yang ditolak tidak meninggalkan jejak riwayat.
        $this->assertSame(2, $letter->logs()->count());
        $this->assertDatabaseHas('incoming_letter_logs', ['incoming_letter_id' => $letter->id, 'to_status' => 'archived']);
    }

    public function test_closed_letters_cannot_be_edited(): void
    {
        $this->loginAs('sekdes@penambangan.test');
        $done = $this->incoming(['status' => 'done']);
        $archived = $this->incoming(['status' => 'archived']);

        foreach ([$done, $archived] as $letter) {
            $this->get(route('staff.sekretariat.masuk.edit', $letter))->assertForbidden();
            $this->put(route('staff.sekretariat.masuk.update', $letter), $this->incomingPayload(['letter_number' => 'BARU/1']))->assertForbidden();
        }
    }

    public function test_update_records_changes_and_ignores_status_and_agenda_fields(): void
    {
        $this->loginAs('administrasi@penambangan.test');
        $letter = $this->incoming(['subject' => 'Perihal lama']);
        $agenda = $letter->agenda_number;

        $this->put(route('staff.sekretariat.masuk.update', $letter), $this->incomingPayload([
            'letter_number' => $letter->letter_number, 'sender' => $letter->sender, 'subject' => 'Perihal baru',
            'status' => 'done', 'agenda_number' => 'SM-HACK-0001', 'created_by' => 999,
        ]))->assertRedirect(route('staff.sekretariat.masuk.show', $letter));

        $fresh = $letter->fresh();
        $this->assertSame('Perihal baru', $fresh->subject);
        $this->assertSame('new', $fresh->status);              // status hanya lewat alur
        $this->assertSame($agenda, $fresh->agenda_number);     // nomor agenda tidak dapat diubah
        $log = AuditLog::where('module', 'surat-masuk')->where('action', 'update')->firstOrFail();
        $this->assertSame(['dari' => 'Perihal lama', 'menjadi' => 'Perihal baru'], $log->metadata['changes']['subject']);
    }

    // ------------------------------------------------------------ disposisi

    public function test_creating_a_disposition_links_the_letter_and_advances_its_status(): void
    {
        $this->loginAs('sekdes@penambangan.test');
        $letter = $this->incoming();
        $to = User::where('email', 'administrasi@penambangan.test')->value('id');

        $this->post(route('staff.kantor.disposisi.store'), [
            'to_user_id' => $to, 'subject' => 'Tindak lanjut undangan', 'related_type' => 'incoming_letter', 'related_id' => $letter->id,
        ])->assertRedirect(route('staff.kantor.disposisi.index'));

        $this->assertSame('in_progress', $letter->fresh()->status);
        $this->assertSame(1, $letter->dispositions()->count());
        // logs() terbaru-dulu; dibalik = urutan kronologis (surat dibuat langsung oleh helper, jadi tanpa log awal 'new').
        $this->assertSame(['pending_disposition', 'in_progress'], $letter->logs()->pluck('to_status')->reverse()->values()->all());

        $this->get(route('staff.sekretariat.masuk.show', $letter))->assertOk()->assertSee('Tindak lanjut undangan');
        $this->get(route('staff.kantor.disposisi.index'))->assertOk();
    }

    public function test_second_disposition_does_not_change_the_status_again(): void
    {
        $this->loginAs('sekdes@penambangan.test');
        $letter = $this->incoming(['status' => 'in_progress']);
        $to = User::where('email', 'administrasi@penambangan.test')->value('id');

        $this->post(route('staff.kantor.disposisi.store'), ['to_user_id' => $to, 'subject' => 'Tambahan', 'related_type' => 'incoming_letter', 'related_id' => $letter->id]);

        $this->assertSame('in_progress', $letter->fresh()->status);
        $this->assertSame(1, $letter->dispositions()->count());
    }

    public function test_disposition_is_rejected_for_closed_letters_and_users_without_mail_permission(): void
    {
        $to = User::where('email', 'administrasi@penambangan.test')->value('id');
        $done = $this->incoming(['status' => 'done']);
        $open = $this->incoming();

        $this->loginAs('sekdes@penambangan.test');
        $this->post(route('staff.kantor.disposisi.store'), ['to_user_id' => $to, 'subject' => 'x', 'related_type' => 'incoming_letter', 'related_id' => $done->id])
            ->assertSessionHasErrors('related_id');

        $this->loginAs('staff@penambangan.test'); // pelayanan: tanpa mail.manage
        $this->post(route('staff.kantor.disposisi.store'), ['to_user_id' => $to, 'subject' => 'x', 'related_type' => 'incoming_letter', 'related_id' => $open->id])
            ->assertForbidden();

        $this->assertDatabaseCount('dispositions', 0);
        $this->assertSame('new', $open->fresh()->status);
    }

    // ------------------------------------------------------------ daftar, filter, paginasi

    public function test_list_filters_run_in_the_database(): void
    {
        $this->incoming(['sender' => 'Dinas Alfa', 'subject' => 'Soal air', 'priority' => 'urgent', 'status' => 'new', 'received_date' => now()->subDays(1)->toDateString()]);
        $this->incoming(['sender' => 'Dinas Beta', 'subject' => 'Soal jalan', 'priority' => 'low', 'status' => 'in_progress', 'received_date' => now()->subDays(10)->toDateString()]);
        $this->incoming(['sender' => 'Dinas Gamma', 'subject' => 'Soal pajak', 'priority' => 'normal', 'status' => 'done', 'received_date' => now()->subDays(20)->toDateString()]);
        $this->loginAs('administrasi@penambangan.test');

        $subjects = fn (array $q) => $this->get(route('staff.sekretariat.masuk.index', $q))->assertOk()->viewData('letters')->pluck('subject')->sort()->values()->all();

        $this->assertSame(['Soal air', 'Soal jalan', 'Soal pajak'], $subjects([]));
        $this->assertSame(['Soal air'], $subjects(['q' => 'alfa']));
        $this->assertSame(['Soal jalan'], $subjects(['q' => 'JALAN']));
        $this->assertSame(['Soal air', 'Soal jalan'], $subjects(['status' => 'open']));
        $this->assertSame(['Soal pajak'], $subjects(['status' => 'done']));
        $this->assertSame(['Soal air'], $subjects(['priority' => 'urgent']));
        $this->assertSame(['Soal jalan', 'Soal pajak'], $subjects(['to' => now()->subDays(5)->toDateString()]));
        $this->assertSame(['Soal air', 'Soal jalan'], $subjects(['from' => now()->subDays(15)->toDateString()]));
        $this->assertSame([], $subjects(['q' => '%']));                                 // wildcard = teks biasa
        $this->get(route('staff.sekretariat.masuk.index', ['q' => ['a'], 'status' => ['b'], 'priority' => ['c']]))->assertOk(); // array tidak merusak halaman
    }

    public function test_list_paginates_and_shows_status_counts(): void
    {
        for ($i = 0; $i < 13; $i++) {
            $this->incoming(['status' => $i < 4 ? 'new' : 'in_progress']);
        }
        $this->loginAs('administrasi@penambangan.test');

        $this->get(route('staff.sekretariat.masuk.index'))->assertOk()
            ->assertViewHas('letters', fn ($p) => $p->count() === 12 && $p->total() === 13)
            ->assertViewHas('counts', fn ($c) => (int) $c['new'] === 4 && (int) $c['in_progress'] === 9);
        $this->get(route('staff.sekretariat.masuk.index', ['page' => 2]))->assertViewHas('letters', fn ($p) => $p->count() === 1);
    }

    // ------------------------------------------------------------ surat keluar

    public function test_creating_an_outgoing_letter_makes_a_draft_without_number(): void
    {
        $user = $this->loginAs('administrasi@penambangan.test');

        $this->post(route('staff.sekretariat.keluar.store'), [
            'destination' => 'Kecamatan Balongbendo', 'subject' => 'Laporan bulanan', 'letter_date' => now()->toDateString(),
            'approval_status' => 'approved', 'letter_number' => 'SK-HACK-0001', 'created_by' => 999,   // harus diabaikan
        ])->assertSessionDoesntHaveErrors();

        $letter = OutgoingLetter::firstOrFail();
        $this->assertSame('draft', $letter->approval_status);
        $this->assertNull($letter->letter_number);
        $this->assertSame($user->id, $letter->created_by);
        $this->assertDatabaseHas('audit_logs', ['module' => 'surat-keluar', 'action' => 'create', 'record_id' => (string) $letter->id]);

        $this->post(route('staff.sekretariat.keluar.store'), ['destination' => '', 'subject' => '', 'letter_date' => 'bukan-tanggal'])
            ->assertSessionHasErrors(['destination', 'subject', 'letter_date']);
    }

    public function test_outgoing_approval_flow_assigns_sequential_numbers(): void
    {
        $year = now()->format('Y');
        $a = $this->outgoing(['approval_status' => 'submitted']);
        $b = $this->outgoing(['approval_status' => 'submitted']);
        $kades = $this->loginAs('kades@penambangan.test');

        $this->patch(route('staff.sekretariat.keluar.approve', $a))->assertSessionDoesntHaveErrors();
        $this->patch(route('staff.sekretariat.keluar.approve', $b));

        $this->assertSame("SK-{$year}-0001", $a->fresh()->letter_number);
        $this->assertSame("SK-{$year}-0002", $b->fresh()->letter_number);
        $this->assertSame('approved', $a->fresh()->approval_status);
        $this->assertSame($kades->id, $a->fresh()->approved_by);
        $this->assertNotNull($a->fresh()->approved_at);
        $this->assertDatabaseHas('audit_logs', ['module' => 'surat-keluar', 'action' => 'approve', 'record_id' => (string) $a->id]);
    }

    public function test_only_submitted_letters_can_be_approved_or_rejected(): void
    {
        $draft = $this->outgoing();
        $approved = $this->outgoing(['approval_status' => 'approved', 'letter_number' => 'SK-2026-0099']);
        $this->loginAs('kades@penambangan.test');

        $this->patch(route('staff.sekretariat.keluar.approve', $draft))->assertSessionHas('error');
        $this->patch(route('staff.sekretariat.keluar.approve', $approved))->assertSessionHas('error');
        $this->patch(route('staff.sekretariat.keluar.reject', $draft), ['rejection_reason' => 'Alasan cukup panjang'])->assertSessionHas('error');

        $this->assertSame('draft', $draft->fresh()->approval_status);
        $this->assertNull($draft->fresh()->letter_number);
        $this->assertSame('SK-2026-0099', $approved->fresh()->letter_number); // nomor tidak berubah
    }

    public function test_creator_cannot_approve_or_reject_own_letter_but_kades_can(): void
    {
        $sekdes = User::where('email', 'sekdes@penambangan.test')->firstOrFail();
        $kades = User::where('email', 'kades@penambangan.test')->firstOrFail();
        $own = $this->outgoing(['approval_status' => 'submitted', 'created_by' => $sekdes->id]);
        $kadesOwn = $this->outgoing(['approval_status' => 'submitted', 'created_by' => $kades->id]);

        $this->loginAs('sekdes@penambangan.test'); // punya mail.approve, tetapi pembuatnya sendiri
        $this->patch(route('staff.sekretariat.keluar.approve', $own))->assertForbidden();
        $this->patch(route('staff.sekretariat.keluar.reject', $own), ['rejection_reason' => 'Alasan cukup panjang'])->assertForbidden();
        $this->assertSame('submitted', $own->fresh()->approval_status);
        $this->get(route('staff.sekretariat.keluar.show', $own))->assertOk()->assertSee('tidak dapat menyetujuinya sendiri')->assertDontSee('Ya, setujui');

        $this->loginAs('kades@penambangan.test'); // penandatangan: boleh menyetujui suratnya sendiri
        $this->patch(route('staff.sekretariat.keluar.approve', $kadesOwn))->assertSessionDoesntHaveErrors();
        $this->assertSame('approved', $kadesOwn->fresh()->approval_status);
    }

    public function test_rejection_needs_a_reason_and_allows_fix_and_resubmit(): void
    {
        $letter = $this->outgoing(['approval_status' => 'submitted']);
        $this->loginAs('kades@penambangan.test');

        $this->patch(route('staff.sekretariat.keluar.reject', $letter), ['rejection_reason' => ''])->assertSessionHasErrors('rejection_reason');
        $this->patch(route('staff.sekretariat.keluar.reject', $letter), ['rejection_reason' => 'abc'])->assertSessionHasErrors('rejection_reason');
        $this->assertSame('submitted', $letter->fresh()->approval_status);

        $this->patch(route('staff.sekretariat.keluar.reject', $letter), ['rejection_reason' => 'Rujukan dokumen belum lengkap'])->assertSessionDoesntHaveErrors();
        $this->assertSame('rejected', $letter->fresh()->approval_status);
        $this->assertSame('Rujukan dokumen belum lengkap', $letter->fresh()->rejection_reason);
        $this->assertNull($letter->fresh()->letter_number);

        $this->loginAs('administrasi@penambangan.test'); // pembuat memperbaiki dan mengajukan lagi
        $this->get(route('staff.sekretariat.keluar.edit', $letter))->assertOk()->assertSee('Rujukan dokumen belum lengkap');
        $this->put(route('staff.sekretariat.keluar.update', $letter), ['destination' => 'Tujuan diperbaiki', 'subject' => 'Perihal diperbaiki', 'letter_date' => now()->toDateString()])->assertSessionDoesntHaveErrors();
        $this->patch(route('staff.sekretariat.keluar.submit', $letter))->assertSessionDoesntHaveErrors();
        $this->assertSame('submitted', $letter->fresh()->approval_status);
        $this->assertNull($letter->fresh()->rejection_reason);
    }

    public function test_submitted_and_approved_letters_are_locked_from_editing(): void
    {
        $submitted = $this->outgoing(['approval_status' => 'submitted']);
        $approved = $this->outgoing(['approval_status' => 'approved', 'letter_number' => 'SK-2026-0050']);
        $this->loginAs('administrasi@penambangan.test');
        $payload = ['destination' => 'Ubah', 'subject' => 'Ubah', 'letter_date' => now()->toDateString()];

        foreach ([$submitted, $approved] as $letter) {
            $this->get(route('staff.sekretariat.keluar.edit', $letter))->assertForbidden();
            $this->put(route('staff.sekretariat.keluar.update', $letter), $payload)->assertForbidden();
            $this->patch(route('staff.sekretariat.keluar.submit', $letter))->assertForbidden();
        }
        $this->assertNotSame('Ubah', $approved->fresh()->subject);
    }

    public function test_sending_requires_approval_and_happens_once(): void
    {
        $draft = $this->outgoing();
        $approved = $this->outgoing(['approval_status' => 'approved', 'letter_number' => 'SK-2026-0051']);
        $this->loginAs('administrasi@penambangan.test');

        $this->patch(route('staff.sekretariat.keluar.send', $draft))->assertSessionHas('error');
        $this->assertSame('not_sent', $draft->fresh()->delivery_status);

        $this->patch(route('staff.sekretariat.keluar.send', $approved))->assertSessionHas('success');
        $this->assertSame('sent', $approved->fresh()->delivery_status);
        $this->assertNotNull($approved->fresh()->sent_at);

        $this->patch(route('staff.sekretariat.keluar.send', $approved))->assertSessionHas('error'); // tidak dua kali
    }

    public function test_outgoing_list_filters_and_attachment_download(): void
    {
        $this->outgoing(['destination' => 'Dinas Alfa', 'subject' => 'Surat A', 'approval_status' => 'draft']);
        $withFile = $this->outgoing(['destination' => 'Dinas Beta', 'subject' => 'Surat B', 'approval_status' => 'approved', 'letter_number' => 'SK-2026-0070', 'delivery_status' => 'sent']);
        $this->loginAs('administrasi@penambangan.test');

        $subjects = fn (array $q) => $this->get(route('staff.sekretariat.keluar.index', $q))->assertOk()->viewData('letters')->pluck('subject')->sort()->values()->all();
        $this->assertSame(['Surat A', 'Surat B'], $subjects([]));
        $this->assertSame(['Surat B'], $subjects(['approval' => 'approved']));
        $this->assertSame(['Surat B'], $subjects(['delivery' => 'sent']));
        $this->assertSame(['Surat A'], $subjects(['q' => 'alfa']));
        $this->assertSame(['Surat B'], $subjects(['q' => 'sk-2026-0070']));

        $this->put(route('staff.sekretariat.keluar.update', $this->outgoing()), [
            'destination' => 'X', 'subject' => 'Dengan berkas', 'letter_date' => now()->toDateString(),
            'attachment' => UploadedFile::fake()->create('draft.pdf', 50, 'application/pdf'),
        ]);
        $letter = OutgoingLetter::where('subject', 'Dengan berkas')->firstOrFail();
        Storage::disk('local')->assertExists($letter->attachment_path);
        $this->assertStringStartsWith('letters/outgoing/', $letter->attachment_path);
        $this->get(route('staff.sekretariat.keluar.attachment', $letter))->assertOk()->assertDownload('draft.pdf');

        $this->loginAs('berita@penambangan.test');
        $this->get(route('staff.sekretariat.keluar.attachment', $letter))->assertForbidden();
        $this->assertNotNull($withFile->id);
    }

    // ------------------------------------------------------------ pencarian global & dashboard

    public function test_global_search_finds_letters_only_for_mail_viewers(): void
    {
        $this->incoming(['subject' => 'Undangan Sosialisasi Uji', 'sender' => 'Dinas Uji']);
        $this->outgoing(['subject' => 'Balasan Sosialisasi Uji']);

        $this->loginAs('administrasi@penambangan.test');
        $groups = collect($this->getJson(route('staff.search', ['q' => 'sosialisasi']))->json('groups'))->keyBy('key');
        $this->assertSame('Undangan Sosialisasi Uji', $groups['surat-masuk']['items'][0]['title']);
        $this->assertSame('Balasan Sosialisasi Uji', $groups['surat-keluar']['items'][0]['title']);

        $this->loginAs('berita@penambangan.test');
        $this->assertSame([], $this->getJson(route('staff.search', ['q' => 'sosialisasi']))->json('groups'));
    }

    public function test_sidebar_lists_sekretariat_only_for_mail_viewers_with_open_letter_badge(): void
    {
        $this->incoming(['status' => 'new']);
        $this->incoming(['status' => 'pending_disposition']);
        $this->incoming(['status' => 'done']);

        $this->loginAs('administrasi@penambangan.test');
        $this->get(route('staff.dashboard'))->assertOk()->assertSee('Surat Masuk')->assertSee('Surat Keluar');

        $this->loginAs('berita@penambangan.test');
        $this->get(route('staff.dashboard'))->assertOk()->assertDontSee('Surat Masuk');
    }

    // ------------------------------------------------------------ seeder

    public function test_seeded_letters_are_consistent_with_the_workflow_rules(): void
    {
        $this->seed(DatabaseSeeder::class);

        $incoming = IncomingLetter::with('dispositions', 'logs')->get();
        $this->assertCount(12, $incoming);
        $this->assertSame($incoming->count(), $incoming->pluck('agenda_number')->unique()->count());
        $this->assertSame(0, $incoming->filter(fn ($l) => ! preg_match('/^SM-\d{4}-\d{4}$/', $l->agenda_number))->count());

        foreach ($incoming as $letter) {
            $this->assertSame($letter->status, $letter->logs->first()->to_status, "log terakhir {$letter->agenda_number} harus sama dengan status");
            if (in_array($letter->status, ['in_progress', 'done', 'archived'], true)) {
                $this->assertGreaterThan(0, $letter->dispositions->count(), "{$letter->agenda_number} butuh disposisi");
            }
            if (in_array($letter->status, ['done', 'archived'], true)) {
                $this->assertSame(0, $letter->dispositions->whereIn('status', ['pending', 'in_progress'])->count(), "{$letter->agenda_number} selesai tetapi disposisi terbuka");
            }
        }
        $this->assertSame(['archived', 'done', 'in_progress', 'new', 'pending_disposition'], $incoming->pluck('status')->unique()->sort()->values()->all());

        $outgoing = OutgoingLetter::all();
        $this->assertCount(8, $outgoing);
        foreach ($outgoing as $letter) {
            $this->assertSame($letter->approval_status === 'approved', $letter->letter_number !== null, 'surat bernomor hanya bila disetujui');
            if ($letter->delivery_status === 'sent') {
                $this->assertSame('approved', $letter->approval_status);
            }
        }
        $this->assertSame($outgoing->whereNotNull('letter_number')->count(), $outgoing->pluck('letter_number')->filter()->unique()->count());
    }

    public function test_seeding_twice_does_not_duplicate_letters(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(12, IncomingLetter::count());
        $this->assertSame(8, OutgoingLetter::count());
    }
}
