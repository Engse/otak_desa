<?php

namespace Tests\Feature;

use App\Models\Disposition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Regresi keamanan disposisi: sebelumnya siapa pun dengan dashboard.view dapat mengubah status disposisi orang lain (IDOR). */
class DisposisiSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
    }

    private function disposition(string $fromEmail, string $toEmail, array $o = []): Disposition
    {
        return Disposition::create($o + [
            'disposition_number' => 'DSP-TEST-'.strtoupper(substr(md5(uniqid('', true)), 0, 6)),
            'from_user_id' => User::where('email', $fromEmail)->value('id'),
            'to_user_id' => User::where('email', $toEmail)->value('id'),
            'subject' => 'Tindak lanjut uji',
            'status' => 'pending',
        ]);
    }

    public function test_unrelated_staff_cannot_change_someone_elses_disposition(): void
    {
        $d = $this->disposition('sekdes@penambangan.test', 'administrasi@penambangan.test');

        $this->loginAs('pembangunan@penambangan.test'); // bukan pengirim, bukan penerima, bukan kades
        $this->patch(route('staff.kantor.disposisi.update-status', $d), ['status' => 'done'])->assertForbidden();

        $this->assertSame('pending', $d->fresh()->status);
        $this->assertNull($d->fresh()->completed_at);
    }

    public function test_recipient_sender_and_kades_may_update(): void
    {
        foreach (['administrasi@penambangan.test', 'sekdes@penambangan.test', 'kades@penambangan.test'] as $email) {
            $d = $this->disposition('sekdes@penambangan.test', 'administrasi@penambangan.test');
            $this->loginAs($email);

            $this->patch(route('staff.kantor.disposisi.update-status', $d), ['status' => 'in_progress'])->assertRedirect()->assertSessionHas('success');
            $this->assertSame('in_progress', $d->fresh()->status, $email);
        }
    }

    public function test_status_transitions_are_validated_in_the_backend(): void
    {
        $d = $this->disposition('sekdes@penambangan.test', 'administrasi@penambangan.test');
        $this->loginAs('administrasi@penambangan.test');

        $this->patch(route('staff.kantor.disposisi.update-status', $d), ['status' => 'done'])->assertSessionHas('success');
        $this->assertNotNull($d->fresh()->completed_at);

        // selesai adalah status akhir: tidak bisa dibuka lagi lewat endpoint ini
        $this->patch(route('staff.kantor.disposisi.update-status', $d), ['status' => 'pending'])->assertSessionHas('error');
        $this->assertSame('done', $d->fresh()->status);

        $this->patch(route('staff.kantor.disposisi.update-status', $d), ['status' => 'terserah'])->assertSessionHasErrors('status');
    }

    public function test_status_changes_are_audited(): void
    {
        $d = $this->disposition('sekdes@penambangan.test', 'administrasi@penambangan.test');
        $this->loginAs('administrasi@penambangan.test');

        $this->patch(route('staff.kantor.disposisi.update-status', $d), ['status' => 'in_progress']);

        $this->assertDatabaseHas('audit_logs', ['module' => 'disposisi', 'action' => 'update', 'record_type' => 'Disposition', 'record_id' => (string) $d->id]);
    }

    public function test_disposition_cannot_be_addressed_to_a_citizen_or_to_oneself(): void
    {
        $warga = User::create(['name' => 'Warga Biasa', 'email' => 'warga.uji@penambangan.test', 'password' => Hash::make('x'), 'role' => 'warga']);
        $sekdes = $this->loginAs('sekdes@penambangan.test');

        $base = ['subject' => 'Uji tujuan', 'instruction' => 'Mohon ditindaklanjuti'];

        $this->post(route('staff.kantor.disposisi.store'), $base + ['to_user_id' => $warga->id])->assertSessionHasErrors('to_user_id');
        $this->post(route('staff.kantor.disposisi.store'), $base + ['to_user_id' => $sekdes->id])->assertSessionHasErrors('to_user_id');
        $this->post(route('staff.kantor.disposisi.store'), $base + ['to_user_id' => 999999])->assertSessionHasErrors('to_user_id');
        $this->assertDatabaseCount('dispositions', 0);

        $staff = User::where('email', 'administrasi@penambangan.test')->first();
        $this->post(route('staff.kantor.disposisi.store'), $base + ['to_user_id' => $staff->id])->assertRedirect(route('staff.kantor.disposisi.index'));
        $this->assertDatabaseCount('dispositions', 1);
        $this->assertDatabaseHas('audit_logs', ['module' => 'disposisi', 'action' => 'create']);
    }

    public function test_related_object_must_exist_and_type_must_be_known(): void
    {
        $this->loginAs('sekdes@penambangan.test');
        $to = User::where('email', 'administrasi@penambangan.test')->value('id');
        $base = ['subject' => 'Uji terkait', 'to_user_id' => $to];

        $this->post(route('staff.kantor.disposisi.store'), $base + ['related_type' => 'complaint', 'related_id' => 424242])->assertSessionHasErrors('related_id');
        $this->post(route('staff.kantor.disposisi.store'), $base + ['related_type' => 'users', 'related_id' => 1])->assertSessionHasErrors('related_type');
        $this->assertDatabaseCount('dispositions', 0);
    }
}
