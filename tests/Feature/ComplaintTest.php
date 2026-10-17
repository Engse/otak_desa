<?php

namespace Tests\Feature;

use App\Models\Complaint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComplaintTest extends TestCase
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
            'reporter_name' => 'Siti Aminah',
            'reporter_contact' => '081200000001',
            'category' => 'infrastruktur',
            'subject' => 'Jalan berlubang di RT 01',
            'description' => 'Terdapat lubang besar yang membahayakan pengendara.',
            'location' => 'RT 01 RW 01',
        ];
    }

    public function test_public_can_submit_a_complaint_with_number_and_tracking_code(): void
    {
        $this->post(route('public.pengaduan.submit'), $this->payload())
            ->assertRedirect(route('public.pengaduan.create'))
            ->assertSessionHas('complaint_number', 'ADU-'.now()->year.'-0001')
            ->assertSessionHas('tracking_code');

        $complaint = Complaint::firstOrFail();
        $this->assertSame('open', $complaint->status);
        $this->assertSame(6, strlen($complaint->tracking_code));
        $this->assertSame('medium', $complaint->priority);
    }

    public function test_complaint_numbers_increment_per_year(): void
    {
        $this->post(route('public.pengaduan.submit'), $this->payload());
        $this->post(route('public.pengaduan.submit'), $this->payload());

        $this->assertSame(['ADU-'.now()->year.'-0001', 'ADU-'.now()->year.'-0002'], Complaint::orderBy('id')->pluck('complaint_number')->all());
    }

    public function test_anonymous_complaint_does_not_store_identity(): void
    {
        $this->post(route('public.pengaduan.submit'), $this->payload(['is_anonymous' => 1, 'reporter_nik' => '9900000000000009']));

        $complaint = Complaint::firstOrFail();
        $this->assertSame('Anonim', $complaint->reporter_name);
        $this->assertNull($complaint->reporter_contact);
        $this->assertNull($complaint->reporter_nik);
    }

    public function test_whistleblowing_gets_high_priority(): void
    {
        $this->post(route('public.pengaduan.submit'), $this->payload(['category' => 'whistleblowing']));

        $this->assertSame('high', Complaint::firstOrFail()->priority);
    }

    public function test_validation_rules(): void
    {
        $this->post(route('public.pengaduan.submit'), [])->assertSessionHasErrors(['reporter_name', 'category', 'subject', 'description']);
        $this->post(route('public.pengaduan.submit'), $this->payload(['category' => 'tidak-ada']))->assertSessionHasErrors('category');
        $this->post(route('public.pengaduan.submit'), $this->payload(['reporter_nik' => '12']))->assertSessionHasErrors('reporter_nik');
        $this->post(route('public.pengaduan.submit'), $this->payload(['attachment' => UploadedFile::fake()->create('x.exe', 5, 'application/x-msdownload')]))->assertSessionHasErrors('attachment');

        $this->assertSame(0, Complaint::count());
    }

    public function test_status_needs_number_and_tracking_code(): void
    {
        $this->post(route('public.pengaduan.submit'), $this->payload());
        $complaint = Complaint::firstOrFail();

        $this->get(route('public.pengaduan.status', ['nomor' => $complaint->complaint_number, 'kode' => $complaint->tracking_code]))
            ->assertOk()->assertSee('Jalan berlubang di RT 01');

        $this->get(route('public.pengaduan.status', ['nomor' => $complaint->complaint_number, 'kode' => 'SALAH1']))
            ->assertOk()->assertSee('Pengaduan tidak ditemukan')->assertDontSee('Jalan berlubang di RT 01');

        $this->get(route('public.pengaduan.status', ['nomor' => $complaint->complaint_number]))
            ->assertOk()->assertDontSee('Jalan berlubang di RT 01');
    }

    public function test_staff_can_respond_and_reporter_sees_the_response(): void
    {
        $this->post(route('public.pengaduan.submit'), $this->payload());
        $complaint = Complaint::firstOrFail();

        $this->loginAs('staff@penambangan.test');
        $this->post(route('staff.kantor.pengaduan.respond', $complaint->id), ['response' => 'Sedang kami tindaklanjuti.', 'status' => 'in_progress'])
            ->assertSessionHas('success');
        auth()->logout();

        $this->assertSame('in_progress', $complaint->fresh()->status);
        $this->get(route('public.pengaduan.status', ['nomor' => $complaint->complaint_number, 'kode' => $complaint->tracking_code]))
            ->assertSee('Sedang kami tindaklanjuti.');
    }

    public function test_staff_are_notified_of_new_complaints(): void
    {
        $this->post(route('public.pengaduan.submit'), $this->payload());

        $staff = \App\Models\User::where('email', 'staff@penambangan.test')->first();
        $this->assertSame(1, $staff->unreadNotifications()->count());
    }

    public function test_attachment_is_private_and_requires_authorization(): void
    {
        $this->post(route('public.pengaduan.submit'), $this->payload(['attachment' => UploadedFile::fake()->create('foto.pdf', 50, 'application/pdf')]));
        $complaint = Complaint::firstOrFail();

        Storage::disk('local')->assertExists($complaint->attachment);
        Storage::disk('public')->assertMissing($complaint->attachment);

        $this->get(route('staff.kantor.pengaduan.attachment', $complaint->id))->assertRedirect(route('public.home'));

        $this->loginAs('berita@penambangan.test');
        $this->get(route('staff.kantor.pengaduan.attachment', $complaint->id))->assertForbidden();

        $this->loginAs('staff@penambangan.test');
        $this->get(route('staff.kantor.pengaduan.attachment', $complaint->id))->assertOk();
    }

    public function test_api_creates_a_complaint_and_validates_with_json(): void
    {
        $this->postJson('/api/complaints', $this->payload())
            ->assertCreated()->assertJsonStructure(['data' => ['complaint_number', 'tracking_code', 'status']]);

        $this->postJson('/api/complaints', ['subject' => 'x'])->assertStatus(422)->assertJsonValidationErrors(['category', 'description']);
    }

    public function test_tracking_code_is_not_exposed_through_serialization(): void
    {
        $this->post(route('public.pengaduan.submit'), $this->payload());

        $this->assertArrayNotHasKey('tracking_code', Complaint::firstOrFail()->toArray());
    }
}
