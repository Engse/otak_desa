<?php

namespace Tests\Feature;

use App\Models\LetterRequest;
use App\Models\LetterType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
    }

    private function payload(array $override = []): array
    {
        return $override + [
            'letter_type_id' => LetterType::where('code', 'SKD')->value('id'),
            'applicant_name' => 'Budi Santoso',
            'nik' => '9900000000000001',
            'phone_number' => '+62 812-3456-7890',
            'address' => 'Dusun A RT 01 RW 01',
            'purpose' => 'Keperluan administrasi',
            'ktp_file' => UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf'),
            'kk_file' => UploadedFile::fake()->create('kk.pdf', 100, 'application/pdf'),
        ];
    }

    private function submit(array $override = []): LetterRequest
    {
        $this->post(route('public.layanan.submit'), $this->payload($override))->assertSessionHasNoErrors();

        return LetterRequest::latest('id')->firstOrFail();
    }

    public function test_public_can_submit_a_request_and_gets_a_number(): void
    {
        $this->post(route('public.layanan.submit'), $this->payload())
            ->assertRedirect()
            ->assertSessionHas('letter_number');

        $request = LetterRequest::firstOrFail();
        $this->assertSame('SRT-'.now()->year.'-0001', $request->request_number);
        $this->assertSame('submitted', $request->status);
        $this->assertSame('081234567890', $request->phone_number);
        $this->assertSame(2, $request->attachments()->count());
        $this->assertSame(1, $request->logs()->count());
        $this->assertSame(1, $request->notifications()->count());
        $this->assertNotEmpty($request->ai_check_result);
    }

    public function test_request_numbers_increment(): void
    {
        $this->submit();
        $second = $this->submit(['nik' => '9900000000000002']);

        $this->assertSame('SRT-'.now()->year.'-0002', $second->request_number);
    }

    public function test_attachments_are_private(): void
    {
        $request = $this->submit();

        foreach ($request->attachments as $attachment) {
            Storage::disk('local')->assertExists($attachment->file_path);
            Storage::disk('public')->assertMissing($attachment->file_path);
        }
    }

    public function test_form_validation(): void
    {
        $this->post(route('public.layanan.submit'), $this->payload(['nik' => '123']))->assertSessionHasErrors('nik');
        $this->post(route('public.layanan.submit'), $this->payload(['letter_type_id' => 9999]))->assertSessionHasErrors('letter_type_id');
        $this->post(route('public.layanan.submit'), $this->payload(['ktp_file' => UploadedFile::fake()->create('evil.php', 5, 'application/x-php')]))->assertSessionHasErrors('ktp_file');
        $this->post(route('public.layanan.submit'), $this->payload(['applicant_name' => '']))->assertSessionHasErrors('applicant_name');

        $this->assertSame(0, LetterRequest::count());
    }

    public function test_status_requires_both_request_number_and_phone(): void
    {
        $request = $this->submit();

        $this->get(route('public.layanan.status', ['nomor' => $request->request_number, 'hp' => '0812 3456 7890']))
            ->assertOk()->assertSee($request->letterType->name)->assertSee('Diajukan');

        $this->get(route('public.layanan.status', ['nomor' => $request->request_number, 'hp' => '081200000000']))
            ->assertOk()->assertSee('Permohonan tidak ditemukan');

        $this->get(route('public.layanan.status', ['nomor' => $request->request_number]))
            ->assertOk()->assertDontSee($request->letterType->name.' ');
    }

    public function test_status_cannot_be_looked_up_by_nik(): void
    {
        $this->submit();

        $this->get(route('public.layanan.status', ['nomor' => '9900000000000001', 'hp' => '081234567890']))
            ->assertOk()->assertSee('Permohonan tidak ditemukan');
    }

    public function test_staff_can_change_status_and_applicant_is_notified(): void
    {
        $request = $this->submit();
        $this->loginAs('staff@penambangan.test');

        $this->patch(route('staff.pelayanan.update-status', $request->id), ['status' => 'processing'])->assertSessionHas('success');

        $request->refresh();
        $this->assertSame('processing', $request->status);
        $this->assertSame(2, $request->logs()->count());
        $this->assertTrue($request->notifications()->where('channel', 'app')->where('message', 'like', '%diproses%')->exists());
    }

    public function test_needs_revision_requires_a_note_and_rejection_requires_a_reason(): void
    {
        $request = $this->submit();
        $this->loginAs('staff@penambangan.test');

        $this->patch(route('staff.pelayanan.update-status', $request->id), ['status' => 'needs_revision'])->assertSessionHasErrors('note');
        $this->patch(route('staff.pelayanan.update-status', $request->id), ['status' => 'rejected'])->assertSessionHasErrors('rejection_reason');

        $this->patch(route('staff.pelayanan.update-status', $request->id), ['status' => 'needs_revision', 'note' => 'Foto KK kurang jelas'])->assertSessionHasNoErrors();
        $this->assertSame('needs_revision', $request->fresh()->status);
    }

    public function test_completed_status_sets_completion_time(): void
    {
        $request = $this->submit();
        $this->loginAs('staff@penambangan.test');

        $this->patch(route('staff.pelayanan.update-status', $request->id), ['status' => 'completed']);

        $this->assertNotNull($request->fresh()->completed_at);
    }

    public function test_attachments_require_authorization_and_are_audited(): void
    {
        $request = $this->submit();
        $attachment = $request->attachments()->first();

        $this->get(route('staff.pelayanan.attachment', $attachment->id))->assertRedirect(route('public.home'));

        $this->loginAs('berita@penambangan.test');
        $this->get(route('staff.pelayanan.attachment', $attachment->id))->assertForbidden();

        $this->loginAs('staff@penambangan.test');
        $this->get(route('staff.pelayanan.attachment', $attachment->id))->assertOk();
        $this->assertDatabaseHas('audit_logs', ['action' => 'view_sensitive', 'module' => 'pelayanan']);
    }

    public function test_service_status_api_needs_number_and_phone(): void
    {
        $request = $this->submit();

        $this->getJson('/api/service/status?nomor='.$request->request_number.'&hp=081234567890')
            ->assertOk()->assertJsonPath('data.status', 'submitted');

        $this->getJson('/api/service/status?nomor='.$request->request_number.'&hp=0800')->assertNotFound();
        $this->getJson('/api/service/status?nomor='.$request->request_number)->assertStatus(422);
    }
}
