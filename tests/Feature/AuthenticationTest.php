<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
    }

    public function test_staff_can_login_with_email_and_password(): void
    {
        $this->post(route('staff.login'), ['email' => 'kades@penambangan.test', 'password' => 'password'])
            ->assertRedirect(route('kades.dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('audit_logs', ['action' => 'login', 'module' => 'auth']);
    }

    public function test_regular_staff_is_redirected_to_staff_dashboard(): void
    {
        $this->post(route('staff.login'), ['email' => 'staff@penambangan.test', 'password' => 'password'])
            ->assertRedirect(route('staff.dashboard'));
    }

    public function test_pin_login_is_still_supported(): void
    {
        $this->post(route('staff.login'), ['email' => 'kades@penambangan.test', 'password' => '8888'])
            ->assertRedirect(route('kades.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_wrong_password_is_rejected_and_audited(): void
    {
        $this->post(route('staff.login'), ['email' => 'kades@penambangan.test', 'password' => 'salah'])
            ->assertSessionHas('error');

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'login_failed']);
    }

    public function test_non_staff_account_cannot_login_to_staff_area(): void
    {
        User::create(['name' => 'Warga', 'email' => 'warga@penambangan.test', 'password' => Hash::make('password'), 'role' => 'warga']);

        $this->post(route('staff.login'), ['email' => 'warga@penambangan.test', 'password' => 'password'])
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_login_validates_input(): void
    {
        $this->post(route('staff.login'), ['email' => 'bukan-email', 'password' => ''])
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_login_is_rate_limited_after_repeated_failures(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('staff.login'), ['email' => 'kades@penambangan.test', 'password' => 'salah']);
        }

        $this->post(route('staff.login'), ['email' => 'kades@penambangan.test', 'password' => 'password'])
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_logout_ends_session_and_is_audited(): void
    {
        $this->loginAs('kades@penambangan.test');

        $this->post(route('staff.logout'))->assertRedirect(route('public.home'));

        $this->assertGuest();
        $this->assertTrue(AuditLog::where('action', 'logout')->exists());
    }

    public function test_staff_area_requires_login(): void
    {
        $this->get(route('staff.dashboard'))->assertRedirect(route('public.home'));
        $this->get(route('staff.berita.index'))->assertRedirect(route('public.home'));
        $this->get(route('kades.dashboard'))->assertRedirect(route('public.home'));
    }
}
