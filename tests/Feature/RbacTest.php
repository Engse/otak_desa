<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
    }

    /** @return array<string, array{0:string,1:string,2:int}> */
    public static function accessMatrix(): array
    {
        return [
            // operator berita: hanya berita/media/dashboard
            'operator -> berita' => ['berita@penambangan.test', 'staff.berita.index', 200],
            'operator -> media' => ['berita@penambangan.test', 'staff.media.index', 200],
            'operator -> pelayanan' => ['berita@penambangan.test', 'staff.pelayanan.index', 403],
            'operator -> knowledge' => ['berita@penambangan.test', 'staff.knowledge.index', 403],
            'operator -> arsip' => ['berita@penambangan.test', 'staff.arsip.index', 403],
            'operator -> audit' => ['berita@penambangan.test', 'staff.audit.index', 403],
            'operator -> data science' => ['berita@penambangan.test', 'staff.data-science.index', 403],
            'operator -> monitoring' => ['berita@penambangan.test', 'staff.monitoring.index', 403],
            // staff pelayanan
            'pelayanan -> pelayanan' => ['staff@penambangan.test', 'staff.pelayanan.index', 200],
            'pelayanan -> pengaduan' => ['staff@penambangan.test', 'staff.kantor.pengaduan.index', 200],
            'pelayanan -> arsip' => ['staff@penambangan.test', 'staff.arsip.index', 200],
            'pelayanan -> berita' => ['staff@penambangan.test', 'staff.berita.index', 403],
            'pelayanan -> audit' => ['staff@penambangan.test', 'staff.audit.index', 403],
            // PPID: dokumen ya, data penduduk tidak
            'ppid -> knowledge' => ['ppid@penambangan.test', 'staff.knowledge.index', 200],
            'ppid -> arsip' => ['ppid@penambangan.test', 'staff.arsip.index', 403],
            'ppid -> pelayanan' => ['ppid@penambangan.test', 'staff.pelayanan.index', 403],
            // staff pembangunan
            'pembangunan -> monitoring' => ['pembangunan@penambangan.test', 'staff.monitoring.index', 200],
            'pembangunan -> data science' => ['pembangunan@penambangan.test', 'staff.data-science.index', 200],
            'pembangunan -> arsip' => ['pembangunan@penambangan.test', 'staff.arsip.index', 403],
            // admin & sekdes
            'admin -> audit' => ['admin@penambangan.test', 'staff.audit.index', 200],
            'sekdes -> audit' => ['sekdes@penambangan.test', 'staff.audit.index', 200],
            // kades: semuanya
            'kades -> berita' => ['kades@penambangan.test', 'staff.berita.index', 200],
            'kades -> audit' => ['kades@penambangan.test', 'staff.audit.index', 200],
            'kades -> pelayanan' => ['kades@penambangan.test', 'staff.pelayanan.index', 200],
            'kades -> arsip' => ['kades@penambangan.test', 'staff.arsip.index', 200],
            'kades -> data science' => ['kades@penambangan.test', 'staff.data-science.index', 200],
            'kades -> dashboard kades' => ['kades@penambangan.test', 'kades.dashboard', 200],
            // dashboard kades khusus kades
            'staff -> dashboard kades' => ['staff@penambangan.test', 'kades.dashboard', 403],
            'admin -> dashboard kades' => ['admin@penambangan.test', 'kades.dashboard', 403],
        ];
    }

    #[DataProvider('accessMatrix')]
    public function test_role_access_matrix(string $email, string $routeName, int $expected): void
    {
        $this->loginAs($email);

        $this->get(route($routeName))->assertStatus($expected);
    }

    public function test_every_staff_role_can_open_its_dashboard(): void
    {
        foreach (['staff@penambangan.test', 'berita@penambangan.test', 'ppid@penambangan.test', 'pembangunan@penambangan.test', 'administrasi@penambangan.test', 'sekdes@penambangan.test', 'admin@penambangan.test', 'kades@penambangan.test'] as $email) {
            $this->loginAs($email);
            $this->get(route('staff.dashboard'))->assertOk();
        }
    }

    public function test_sidebar_only_lists_menus_the_user_may_open(): void
    {
        $this->loginAs('berita@penambangan.test');

        $this->get(route('staff.dashboard'))->assertOk()
            ->assertSee('Semua Berita')
            ->assertDontSee('Audit Log')
            ->assertDontSee('Pelayanan Masyarakat')
            ->assertDontSee('Arsip Masyarakat');
    }

    public function test_kades_holds_every_permission_and_warga_none(): void
    {
        $kades = User::where('email', 'kades@penambangan.test')->first();
        foreach (['news.publish', 'audit.view', 'resident.view', 'ai.use', 'reports.view', 'document.delete'] as $permission) {
            $this->assertTrue($kades->hasPermission($permission), $permission);
        }

        $warga = User::create(['name' => 'Warga', 'email' => 'w@penambangan.test', 'password' => Hash::make('x'), 'role' => 'warga']);
        $this->assertFalse($warga->hasPermission('dashboard.view'));
    }

    public function test_publish_permission_is_limited_to_kades(): void
    {
        $this->assertFalse(User::where('email', 'berita@penambangan.test')->first()->hasPermission('news.publish'));
        $this->assertFalse(User::where('email', 'admin@penambangan.test')->first()->hasPermission('news.publish'));
        $this->assertTrue(User::where('email', 'kades@penambangan.test')->first()->hasPermission('news.publish'));
    }

    public function test_denied_access_is_audited(): void
    {
        $this->loginAs('berita@penambangan.test');
        $this->get(route('staff.pelayanan.index'))->assertForbidden();

        $this->assertDatabaseHas('audit_logs', ['action' => 'denied', 'module' => 'security']);
    }

    public function test_guests_are_redirected_from_every_protected_area(): void
    {
        foreach (['staff.dashboard', 'staff.berita.index', 'staff.pelayanan.index', 'staff.audit.index', 'staff.arsip.index', 'kades.dashboard'] as $name) {
            $this->get(route($name))->assertRedirect(route('public.home'));
        }
    }

    public function test_security_headers_are_present(): void
    {
        $this->get(route('public.home'))
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
