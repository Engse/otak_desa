<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\User;
use App\Notifications\ComplaintResponded;
use App\Notifications\GeneralNotice;
use App\Notifications\ResetWargaPassword;
use App\Notifications\ServiceStatusUpdated;
use App\Notifications\VerifyWargaEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Akun warga (sign up/login), sistem role, pengaduan anonim, dan email balasan desa.
 * Jalankan: php artisan test --filter=WargaAccountTest
 */
class WargaAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
    }

    private function makeWarga(array $override = []): User
    {
        static $n = 0;
        $n++;

        $user = new User;
        $user->forceFill($override + [
            'name' => 'Warga Uji '.$n,
            'email' => "warga.uji{$n}@example.test",
            'password' => 'Rahasia123',
            'role' => User::ROLE_WARGA,
            'is_active' => true,
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }

    private function registerPayload(array $override = []): array
    {
        return $override + [
            'name' => 'Budi Warga',
            'email' => 'Budi.Warga@Example.test',
            'phone_number' => '0812-3456-7890',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'terms' => 1,
        ];
    }

    private function complaintPayload(array $override = []): array
    {
        return $override + [
            'reporter_name' => 'Warga Uji',
            'reporter_contact' => '081200000001',
            'category' => 'infrastruktur',
            'subject' => 'Jalan berlubang di RT 01',
            'description' => 'Terdapat lubang besar yang membahayakan pengendara.',
            'location' => 'RT 01 RW 01',
        ];
    }

    private function letterPayload(array $override = []): array
    {
        return $override + [
            'letter_type_id' => LetterType::where('code', 'SKD')->value('id'),
            'applicant_name' => 'Budi Santoso',
            'nik' => '9900000000000001',
            'phone_number' => '081234567890',
            'address' => 'Dusun A RT 01 RW 01',
            'purpose' => 'Keperluan administrasi',
            'ktp_file' => UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf'),
            'kk_file' => UploadedFile::fake()->create('kk.pdf', 100, 'application/pdf'),
        ];
    }

    // ------------------------------------------------------------------ Sign up

    public function test_resident_can_sign_up_as_warga_and_gets_verification_email(): void
    {
        Notification::fake();

        $this->post(route('warga.register.submit'), $this->registerPayload())
            ->assertRedirect(route('warga.dashboard'));

        $user = User::where('email', 'budi.warga@example.test')->firstOrFail();   // email dinormalkan ke huruf kecil
        $this->assertSame('warga', $user->role);
        $this->assertNull($user->staff_role_id);
        $this->assertNull($user->email_verified_at);
        $this->assertSame('081234567890', $user->phone_number);
        $this->assertTrue(Hash::check('Rahasia123', $user->password));
        $this->assertAuthenticatedAs($user);

        Notification::assertSentTo($user, VerifyWargaEmail::class);
        $this->assertDatabaseHas('audit_logs', ['action' => 'register', 'module' => 'auth']);
    }

    public function test_signup_can_never_choose_a_staff_role(): void
    {
        Notification::fake();

        $this->post(route('warga.register.submit'), $this->registerPayload([
            'role' => 'kades', 'staff_role_id' => 1, 'is_active' => 0, 'email_verified_at' => now()->toDateTimeString(),
        ]));

        $user = User::where('email', 'budi.warga@example.test')->firstOrFail();
        $this->assertSame('warga', $user->role);
        $this->assertNull($user->staff_role_id);
        $this->assertTrue($user->is_active);
        $this->assertNull($user->email_verified_at);   // verifikasi tidak bisa dilewati lewat input
    }

    public function test_signup_validation_and_duplicate_email(): void
    {
        $this->post(route('warga.register.submit'), [])->assertSessionHasErrors(['name', 'email', 'password', 'terms']);

        $this->post(route('warga.register.submit'), $this->registerPayload(['password' => 'pendekaja', 'password_confirmation' => 'pendekaja']))
            ->assertSessionHasErrors('password');   // tanpa angka

        $this->post(route('warga.register.submit'), $this->registerPayload(['email' => 'kades@penambangan.test']))
            ->assertSessionHasErrors('email');      // email staff tidak bisa dipakai mendaftar

        $this->assertSame(0, User::where('role', 'warga')->count());
    }

    public function test_signup_honeypot_creates_no_account(): void
    {
        $this->post(route('warga.register.submit'), $this->registerPayload(['website' => 'http://spam.test']));

        $this->assertSame(0, User::where('role', 'warga')->count());
        $this->assertGuest();
    }

    public function test_email_verification_can_be_disabled_for_local_demo(): void
    {
        config(['portal.warga.require_email_verification' => false]);
        Notification::fake();

        $this->post(route('warga.register.submit'), $this->registerPayload());

        $user = User::where('email', 'budi.warga@example.test')->firstOrFail();
        $this->assertNotNull($user->email_verified_at);
        Notification::assertNotSentTo($user, VerifyWargaEmail::class);
    }

    public function test_verification_link_verifies_only_warga_accounts(): void
    {
        $warga = $this->makeWarga(['email_verified_at' => null]);
        $url = URL::temporarySignedRoute('warga.verify', now()->addMinutes(60), ['id' => $warga->id, 'hash' => sha1($warga->email)]);

        $this->get($url)->assertRedirect(route('warga.login'));
        $this->assertNotNull($warga->fresh()->email_verified_at);

        // Tanda tangan rusak / hash salah / akun staff -> ditolak.
        $this->get(route('warga.verify', ['id' => $warga->id, 'hash' => sha1($warga->email)]))->assertForbidden();   // tidak bertanda tangan

        $other = $this->makeWarga(['email_verified_at' => null]);
        $bad = URL::temporarySignedRoute('warga.verify', now()->addMinutes(60), ['id' => $other->id, 'hash' => sha1('lain@example.test')]);
        $this->get($bad)->assertForbidden();
        $this->assertNull($other->fresh()->email_verified_at);

        $staff = User::where('email', 'staff@penambangan.test')->firstOrFail();
        $staffUrl = URL::temporarySignedRoute('warga.verify', now()->addMinutes(60), ['id' => $staff->id, 'hash' => sha1($staff->email)]);
        $this->get($staffUrl)->assertForbidden();
    }

    // ------------------------------------------------------------------ Login & pemisahan jalur

    public function test_warga_can_login_and_logout(): void
    {
        $warga = $this->makeWarga(['email' => 'login.warga@example.test']);

        $this->post(route('warga.login.submit'), ['email' => 'Login.Warga@example.test', 'password' => 'Rahasia123'])
            ->assertRedirect(route('warga.dashboard'));
        $this->assertAuthenticatedAs($warga);
        $this->assertNotNull($warga->fresh()->last_login_at);

        $this->post(route('warga.logout'))->assertRedirect(route('public.home'));
        $this->assertGuest();
    }

    public function test_wrong_password_and_inactive_account_cannot_login(): void
    {
        $warga = $this->makeWarga(['email' => 'salah.warga@example.test']);

        $this->post(route('warga.login.submit'), ['email' => $warga->email, 'password' => 'SalahBanget1'])
            ->assertRedirect(route('warga.login'))->assertSessionHas('error');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'login_failed']);

        $warga->forceFill(['is_active' => false])->save();
        $this->post(route('warga.login.submit'), ['email' => $warga->email, 'password' => 'Rahasia123'])
            ->assertRedirect(route('warga.login'))->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_staff_credentials_do_not_work_on_the_warga_login_and_vice_versa(): void
    {
        $this->post(route('warga.login.submit'), ['email' => 'kades@penambangan.test', 'password' => 'password'])
            ->assertRedirect(route('warga.login'))->assertSessionHas('error');
        $this->assertGuest();

        $warga = $this->makeWarga();
        $this->post(route('staff.login'), ['email' => $warga->email, 'password' => 'Rahasia123'])->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_warga_login_is_rate_limited(): void
    {
        $warga = $this->makeWarga(['email' => 'limit.warga@example.test']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('warga.login.submit'), ['email' => $warga->email, 'password' => 'Salah12345']);
        }

        $this->post(route('warga.login.submit'), ['email' => $warga->email, 'password' => 'Rahasia123'])->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_staff_login_is_also_locked_per_email_across_ips(): void
    {
        for ($i = 0; $i < 15; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.'.($i + 1)])
                ->post(route('staff.login'), ['email' => 'kades@penambangan.test', 'password' => 'salah-'.$i]);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.9.9.9'])
            ->post(route('staff.login'), ['email' => 'kades@penambangan.test', 'password' => 'password'])
            ->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_deactivated_account_is_logged_out_on_next_request(): void
    {
        $warga = $this->makeWarga();
        $this->actingAs($warga)->get(route('warga.dashboard'))->assertOk();

        $warga->forceFill(['is_active' => false])->save();

        $this->get(route('warga.dashboard'))->assertRedirect(route('public.home'));
        $this->assertGuest();
    }

    // ------------------------------------------------------------------ Role: warga tidak boleh masuk area staff

    public function test_warga_cannot_reach_any_staff_or_kades_area(): void
    {
        $this->actingAs($this->makeWarga());

        foreach ([
            'staff.dashboard', 'staff.database.index', 'staff.database.penduduk.index', 'staff.arsip.index', 'staff.pengguna.index',
            'staff.peran.index', 'staff.audit.index', 'staff.pelayanan.index', 'staff.kantor.pengaduan.index', 'staff.kantor.disposisi.index',
            'staff.knowledge.index', 'staff.monitoring.index', 'staff.sekretariat.masuk.index', 'staff.ai-desa.index', 'kades.dashboard',
        ] as $name) {
            $this->get(route($name))->assertRedirect(route('warga.dashboard'));
        }

        $this->getJson(route('staff.search', ['q' => 'budi']))->assertForbidden();
        $this->post(route('staff.berita.ai-draft'), [])->assertRedirect(route('warga.dashboard'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'denied', 'module' => 'security']);
    }

    public function test_warga_area_requires_a_warga_account(): void
    {
        $this->get(route('warga.dashboard'))->assertRedirect(route('warga.login'));

        $this->actingAs(User::where('email', 'staff@penambangan.test')->firstOrFail())
            ->get(route('warga.dashboard'))->assertRedirect(route('staff.dashboard'));
    }

    public function test_warga_session_never_carries_staff_session_flags(): void
    {
        $warga = $this->makeWarga(['email' => 'flags.warga@example.test']);

        $this->withSession(['is_staff' => true, 'staff_role' => 'kades'])
            ->post(route('warga.login.submit'), ['email' => $warga->email, 'password' => 'Rahasia123']);

        $this->assertNull(session('is_staff'));
        $this->assertNull(session('staff_role'));
    }

    public function test_ai_chat_treats_warga_as_public_scope(): void
    {
        $this->actingAs($this->makeWarga());

        $this->postJson(route('public.ai.chat'), ['message' => 'Apa saja layanan surat?'])->assertOk();
        $this->assertDatabaseHas('ai_conversations', ['channel' => 'public']);
    }

    public function test_idle_staff_session_expires_but_active_one_does_not(): void
    {
        $kades = User::where('email', 'kades@penambangan.test')->firstOrFail();

        $this->actingAs($kades)->withSession(['staff_last_activity' => now()->subMinutes(5)->timestamp])
            ->get(route('staff.dashboard'))->assertOk();

        $this->actingAs($kades)->withSession(['staff_last_activity' => now()->subMinutes(45)->timestamp])
            ->get(route('staff.dashboard'))->assertRedirect(route('public.home'));
        $this->assertGuest();
    }

    public function test_private_pages_are_not_cacheable_and_headers_stay(): void
    {
        $response = $this->actingAs($this->makeWarga())->get(route('warga.dashboard'))->assertOk();

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    // ------------------------------------------------------------------ Lupa kata sandi

    public function test_password_reset_works_for_warga_only(): void
    {
        Notification::fake();
        $warga = $this->makeWarga(['email' => 'lupa.warga@example.test']);
        $staff = User::where('email', 'staff@penambangan.test')->firstOrFail();

        $this->post(route('warga.password.email'), ['email' => $warga->email])->assertSessionHas('success');
        $this->post(route('warga.password.email'), ['email' => $staff->email])->assertSessionHas('success');   // respons sama, tidak membocorkan

        Notification::assertSentTo($warga, ResetWargaPassword::class);
        Notification::assertNotSentTo($staff, ResetWargaPassword::class);

        $token = null;
        Notification::assertSentTo($warga, ResetWargaPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->post(route('warga.password.store'), [
            'token' => $token, 'email' => $warga->email, 'password' => 'BaruAman123', 'password_confirmation' => 'BaruAman123',
        ])->assertRedirect(route('warga.login'));

        $this->assertTrue(Hash::check('BaruAman123', $warga->fresh()->password));
    }

    // ------------------------------------------------------------------ Pengaduan: akun, anonim, email

    public function test_guest_complaint_flow_is_unchanged(): void
    {
        $this->post(route('public.pengaduan.submit'), $this->complaintPayload())
            ->assertSessionHas('complaint_number')->assertSessionMissing('reply_email');

        $complaint = Complaint::firstOrFail();
        $this->assertNull($complaint->user_id);
        $this->assertFalse($complaint->is_anonymous);
    }

    public function test_logged_in_warga_complaint_is_linked_and_staff_sees_the_email(): void
    {
        $warga = $this->makeWarga(['email' => 'pelapor.warga@example.test']);

        $this->actingAs($warga)->post(route('public.pengaduan.submit'), $this->complaintPayload())
            ->assertSessionHas('reply_email');

        $complaint = Complaint::firstOrFail();
        $this->assertSame($warga->id, $complaint->user_id);
        $this->assertFalse($complaint->is_anonymous);
        $this->assertSame('pelapor.warga@example.test', $complaint->reporter_email);

        $this->actingAs(User::where('email', 'kades@penambangan.test')->firstOrFail())
            ->get(route('staff.kantor.pengaduan.show', $complaint))
            ->assertOk()->assertSee('pelapor.warga@example.test');
    }

    public function test_anonymous_complaint_hides_identity_and_email_from_staff(): void
    {
        $warga = $this->makeWarga(['name' => 'Nama Rahasia Pelapor', 'email' => 'rahasia.pelapor@example.test']);

        $this->actingAs($warga)->post(route('public.pengaduan.submit'), $this->complaintPayload([
            'is_anonymous' => 1, 'reporter_name' => 'Nama Rahasia Pelapor', 'reporter_nik' => '9900000000000009',
        ]));

        $complaint = Complaint::firstOrFail();
        $this->assertTrue($complaint->is_anonymous);
        $this->assertSame('Anonim', $complaint->reporter_name);
        $this->assertNull($complaint->reporter_contact);
        $this->assertNull($complaint->reporter_nik);
        $this->assertNull($complaint->reporter_email);          // accessor untuk tampilan staff
        $this->assertSame($warga->id, $complaint->user_id);     // hanya tautan internal untuk balasan

        $this->actingAs(User::where('email', 'kades@penambangan.test')->firstOrFail());
        $this->get(route('staff.kantor.pengaduan.show', $complaint))
            ->assertOk()
            ->assertSee('Pelapor anonim')
            ->assertDontSee('rahasia.pelapor@example.test')
            ->assertDontSee('Nama Rahasia Pelapor');

        $this->get(route('staff.kantor.pengaduan.index'))
            ->assertOk()
            ->assertDontSee('rahasia.pelapor@example.test')
            ->assertDontSee('Nama Rahasia Pelapor');
    }

    public function test_staff_reply_emails_the_verified_owner_even_when_anonymous(): void
    {
        Notification::fake();
        $warga = $this->makeWarga();

        $this->actingAs($warga)->post(route('public.pengaduan.submit'), $this->complaintPayload(['is_anonymous' => 1]));
        $complaint = Complaint::firstOrFail();

        $this->actingAs(User::where('email', 'kades@penambangan.test')->firstOrFail())
            ->post(route('staff.kantor.pengaduan.respond', $complaint), ['response' => 'Akan segera kami perbaiki.', 'status' => 'in_progress'])
            ->assertSessionHas('success', function ($message) {
                return ! str_contains(strtolower($message), 'email');   // tidak menyiratkan ada akun di balik pelapor anonim
            });

        Notification::assertSentTo($warga, ComplaintResponded::class, function ($notification, $channels) {
            return $notification->responseText === 'Akan segera kami perbaiki.'
                && in_array('mail', $channels, true)
                && in_array('database', $channels, true);
        });
        $this->assertSame('in_progress', $complaint->fresh()->status);
    }

    public function test_reply_is_not_emailed_to_unverified_or_guest_reporters(): void
    {
        Notification::fake();
        $unverified = $this->makeWarga(['email_verified_at' => null]);

        $this->actingAs($unverified)->post(route('public.pengaduan.submit'), $this->complaintPayload());
        $this->post(route('warga.logout'));
        $this->post(route('public.pengaduan.submit'), $this->complaintPayload(['subject' => 'Pengaduan tamu']));

        $kades = User::where('email', 'kades@penambangan.test')->firstOrFail();
        $this->actingAs($kades);
        foreach (Complaint::all() as $complaint) {
            $this->post(route('staff.kantor.pengaduan.respond', $complaint), ['response' => 'Sudah ditindaklanjuti.'])->assertSessionHas('success');
        }

        // Tamu & email belum terverifikasi: tidak ada email/notifikasi balasan ke siapa pun.
        Notification::assertNotSentTo($unverified, ComplaintResponded::class);
        Notification::assertSentTimes(ComplaintResponded::class, 0);
        // Petugas tetap mendapat lonceng internal (GeneralNotice, hanya kanal database) saat pengaduan masuk,
        // tetapi tidak pernah email.
        Notification::assertSentTo($kades, GeneralNotice::class, fn ($notification, $channels) => $channels === ['database']);
        $this->assertSame(2, Complaint::count());   // tanggapan tetap tersimpan
        $this->assertDatabaseCount('complaint_responses', 2);
    }

    public function test_complaint_owner_can_read_replies_but_other_citizens_cannot(): void
    {
        $owner = $this->makeWarga();
        $other = $this->makeWarga();

        $this->actingAs($owner)->post(route('public.pengaduan.submit'), $this->complaintPayload());
        $complaint = Complaint::firstOrFail();
        $complaint->responses()->create(['user_id' => User::where('email', 'kades@penambangan.test')->value('id'), 'response' => 'Tanggapan resmi desa.']);

        $this->get(route('warga.pengaduan.show', $complaint))->assertOk()->assertSee('Tanggapan resmi desa.')->assertSee('Petugas Desa');
        $this->get(route('warga.dashboard'))->assertOk()->assertSee('Jalan berlubang di RT 01');

        $this->actingAs($other)->get(route('warga.pengaduan.show', $complaint))->assertNotFound();
        $this->get(route('warga.dashboard'))->assertOk()->assertDontSee('Jalan berlubang di RT 01');
    }

    // ------------------------------------------------------------------ Permohonan surat: akun & email

    public function test_letter_request_by_verified_warga_sends_confirmation_and_status_emails(): void
    {
        Notification::fake();
        $warga = $this->makeWarga();

        $this->actingAs($warga)->post(route('public.layanan.submit'), $this->letterPayload())
            ->assertSessionHasNoErrors()->assertSessionHas('letter_number')->assertSessionHas('reply_email');

        $letter = LetterRequest::firstOrFail();
        $this->assertSame($warga->id, $letter->user_id);
        Notification::assertSentToTimes($warga, ServiceStatusUpdated::class, 1);

        $this->actingAs(User::where('email', 'staff@penambangan.test')->firstOrFail())
            ->patch(route('staff.pelayanan.update-status', $letter->id), ['status' => 'processing'])
            ->assertSessionHas('success');

        Notification::assertSentToTimes($warga, ServiceStatusUpdated::class, 2);

        $this->get(route('staff.pelayanan.show', $letter->id))->assertOk()->assertSee($warga->email);
    }

    public function test_letter_status_email_is_skipped_for_guests_and_unverified_emails(): void
    {
        Notification::fake();
        $unverified = $this->makeWarga(['email_verified_at' => null]);

        $this->post(route('public.layanan.submit'), $this->letterPayload())->assertSessionHasNoErrors();        // tamu
        $this->actingAs($unverified)->post(route('public.layanan.submit'), $this->letterPayload())->assertSessionHasNoErrors();

        $staff = User::where('email', 'staff@penambangan.test')->firstOrFail();
        $this->actingAs($staff);
        foreach (LetterRequest::all() as $letter) {
            $this->patch(route('staff.pelayanan.update-status', $letter->id), ['status' => 'verified'])->assertSessionHas('success');
        }

        // Tidak ada email status ke tamu maupun ke akun yang emailnya belum terverifikasi.
        // (Lonceng internal GeneralNotice untuk petugas saat permohonan masuk memang tetap terkirim.)
        Notification::assertSentTimes(ServiceStatusUpdated::class, 0);
        Notification::assertNotSentTo($unverified, ServiceStatusUpdated::class);
        $this->assertSame(2, LetterRequest::count());
    }

    public function test_letter_owner_can_view_it_and_others_get_404(): void
    {
        $owner = $this->makeWarga();
        $other = $this->makeWarga();

        $this->actingAs($owner)->post(route('public.layanan.submit'), $this->letterPayload());
        $letter = LetterRequest::firstOrFail();

        $this->get(route('warga.surat.show', $letter))->assertOk()->assertSee($letter->request_number);
        $this->actingAs($other)->get(route('warga.surat.show', $letter))->assertNotFound();
    }

    public function test_letter_form_still_works_without_login_unless_login_is_required(): void
    {
        $this->get(route('public.layanan.ajukan'))->assertOk()->assertSee('Daftar');

        config(['portal.warga.require_login_for_letters' => true]);

        $this->get(route('public.layanan.ajukan'))->assertRedirect(route('warga.login'));
        $this->post(route('public.layanan.submit'), $this->letterPayload())->assertRedirect(route('warga.login'));
        $this->assertSame(0, LetterRequest::count());

        $this->actingAs($this->makeWarga())->get(route('public.layanan.ajukan'))->assertOk();
    }

    // ------------------------------------------------------------------ Profil

    public function test_changing_email_requires_password_and_reverification(): void
    {
        Notification::fake();
        $warga = $this->makeWarga(['email' => 'lama.warga@example.test']);
        $this->actingAs($warga);

        $this->put(route('warga.email.update'), ['email' => 'baru.warga@example.test', 'confirm_password' => 'SalahBanget1'])
            ->assertSessionHasErrors('confirm_password');
        $this->assertSame('lama.warga@example.test', $warga->fresh()->email);

        $this->put(route('warga.email.update'), ['email' => 'baru.warga@example.test', 'confirm_password' => 'Rahasia123'])
            ->assertSessionHasNoErrors();

        $fresh = $warga->fresh();
        $this->assertSame('baru.warga@example.test', $fresh->email);
        $this->assertNull($fresh->email_verified_at);
        $this->assertFalse($fresh->canReceiveEmail());
        Notification::assertSentTo($fresh, VerifyWargaEmail::class);
    }

    public function test_profile_update_cannot_change_the_role(): void
    {
        $warga = $this->makeWarga();

        $this->actingAs($warga)->put(route('warga.profil.update'), [
            'name' => 'Nama Baru Warga', 'phone_number' => '0813 0000 1111', 'role' => 'kades', 'staff_role_id' => 1,
        ])->assertSessionHasNoErrors();

        $fresh = $warga->fresh();
        $this->assertSame('Nama Baru Warga', $fresh->name);
        $this->assertSame('081300001111', $fresh->phone_number);
        $this->assertSame('warga', $fresh->role);
        $this->assertNull($fresh->staff_role_id);
    }

    public function test_warga_accounts_never_appear_in_the_staff_user_directory(): void
    {
        $this->makeWarga(['name' => 'Warga Tak Terlihat']);

        $this->actingAs(User::where('email', 'admin@penambangan.test')->firstOrFail())
            ->get(route('staff.pengguna.index'))->assertOk()->assertDontSee('Warga Tak Terlihat');
    }
}
