<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\StaffRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Daftar pengguna & matriks peran-izin (hanya-baca): akses, pencarian, tanpa kebocoran kredensial, konsisten dengan database. */
class UserDirectoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
    }

    /** @return array<string, array{0:string,1:string,2:int}> */
    public static function access(): array
    {
        $out = [];
        foreach (['staff.pengguna.index', 'staff.peran.index'] as $route) {
            foreach ([
                'kades@penambangan.test' => 200, 'admin@penambangan.test' => 200,
                'sekdes@penambangan.test' => 403, 'staff@penambangan.test' => 403, 'administrasi@penambangan.test' => 403,
                'database@penambangan.test' => 403, 'berita@penambangan.test' => 403, 'ppid@penambangan.test' => 403,
            ] as $email => $status) {
                $out["$email -> $route"] = [$email, $route, $status];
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

    public function test_guests_are_redirected(): void
    {
        $this->get(route('staff.pengguna.index'))->assertRedirect();
        $this->get(route('staff.peran.index'))->assertRedirect();
    }

    public function test_user_list_never_exposes_credentials_and_excludes_citizens(): void
    {
        User::create(['name' => 'Warga Publik', 'email' => 'warga.pub@penambangan.test', 'password' => Hash::make('rahasia-warga'), 'role' => 'warga']);
        $admin = $this->loginAs('admin@penambangan.test');

        $response = $this->get(route('staff.pengguna.index'))->assertOk()
            ->assertSee('kades@penambangan.test')->assertSee('Kepala Desa')->assertDontSee('Warga Publik');

        $html = $response->getContent();
        $this->assertStringNotContainsString($admin->password, $html);
        $this->assertStringNotContainsString('remember_token', $html);
        $this->assertStringNotContainsString('rahasia-warga', $html);
    }

    public function test_search_filter_and_pagination(): void
    {
        $this->loginAs('admin@penambangan.test');
        $role = StaffRole::where('slug', 'staff-pelayanan')->firstOrFail();
        for ($i = 1; $i <= 12; $i++) {
            User::create(['name' => 'Petugas Tambahan '.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'email' => "tambahan{$i}@penambangan.test", 'password' => Hash::make('x'), 'role' => 'staff', 'staff_role_id' => $role->id]);
        }

        $names = fn (array $q) => $this->get(route('staff.pengguna.index', $q))->assertOk()->viewData('users')->pluck('name')->all();

        $this->assertCount(15, $names([]));                                             // halaman pertama penuh
        $this->get(route('staff.pengguna.index', ['page' => 2]))->assertViewHas('users', fn ($p) => $p->currentPage() === 2 && $p->count() > 0);
        $this->assertCount(12, array_filter($names(['q' => 'tambahan']), fn ($n) => str_starts_with($n, 'Petugas Tambahan')));
        $this->assertSame(['Petugas Tambahan 07'], $names(['q' => 'tambahan7@']));      // cari lewat email
        $this->assertContains('Petugas Tambahan 01', $names(['role' => (string) $role->id]));
        $this->assertSame([], $names(['q' => '%']));                                    // wildcard = teks biasa
        $this->get(route('staff.pengguna.index', ['q' => ['a'], 'role' => ['b']]))->assertOk();
    }

    public function test_last_activity_comes_from_the_audit_log(): void
    {
        $admin = $this->loginAs('admin@penambangan.test');
        $kades = User::where('email', 'kades@penambangan.test')->firstOrFail();
        AuditLog::create(['user_id' => $kades->id, 'user_name' => $kades->name, 'action' => 'view', 'module' => 'uji', 'description' => 'aktivitas uji']);

        $this->get(route('staff.pengguna.index'))->assertOk()
            ->assertViewHas('lastActivity', fn ($a) => isset($a[$kades->id]) && ! isset($a[999999]));
        $this->assertNotNull($admin);
    }

    public function test_role_matrix_is_read_from_the_database(): void
    {
        $this->loginAs('kades@penambangan.test');

        $response = $this->get(route('staff.peran.index'))->assertOk()
            ->assertSee('resident.sensitive')->assertSee('mail.approve')->assertSee('hanya-baca');

        $response->assertViewHas('roles', fn ($roles) => $roles->count() === StaffRole::count())
            ->assertViewHas('permissions', fn ($perms) => $perms->count() === Permission::count());

        $pelayanan = $response->viewData('roles')->firstWhere('slug', 'staff-pelayanan');
        $this->assertSame(
            StaffRole::where('slug', 'staff-pelayanan')->firstOrFail()->permissions()->count(),
            $pelayanan->permissions->count()
        );
        $this->assertTrue($pelayanan->permissions->pluck('id')->contains(Permission::where('slug', 'resident.view')->value('id')));
        $this->assertFalse($pelayanan->permissions->pluck('id')->contains(Permission::where('slug', 'resident.sensitive')->value('id')));
    }

    public function test_sidebar_shows_access_menu_only_to_permitted_roles(): void
    {
        $this->loginAs('admin@penambangan.test');
        $this->get(route('staff.dashboard'))->assertOk()->assertSee('Pengguna &amp; Akses', false)->assertSee('Daftar Pengguna');

        $this->loginAs('sekdes@penambangan.test');
        $this->get(route('staff.dashboard'))->assertOk()->assertDontSee('Daftar Pengguna');

        $this->loginAs('staff@penambangan.test');
        $this->get(route('staff.dashboard'))->assertOk()->assertDontSee('Daftar Pengguna');
    }
}
