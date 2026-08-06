<?php

namespace Tests\Feature;

use App\Mail\GuruInvitationMail;
use App\Models\Guru;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PortalAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_the_single_portal_for_every_role(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk ke portal')
            ->assertSee('Administrator, kepala sekolah, dan guru')
            ->assertSee(route('login.store'), false)
            ->assertDontSee('filament', false);
    }

    public function test_legacy_teacher_login_redirects_to_the_unified_login(): void
    {
        $this->get(route('guru.login'))
            ->assertRedirect(route('login'));
    }

    #[DataProvider('roleDestinations')]
    public function test_each_role_can_login_and_is_dispatched_to_its_dashboard(
        string $role,
        string $dashboardRoute,
    ): void {
        [$user] = $this->account($role);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('portal'))
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);

        $this->get(route('portal'))
            ->assertRedirect(route($dashboardRoute));
    }

    public static function roleDestinations(): array
    {
        return [
            'administrator' => ['admin', 'admin.dashboard'],
            'kepala sekolah' => ['kepsek', 'kepsek.dashboard'],
            'guru' => ['guru', 'guru.dashboard'],
        ];
    }

    public function test_account_with_unknown_role_cannot_enter_the_portal(): void
    {
        $user = User::factory()->create([
            'email' => 'operator@example.test',
            'password' => Hash::make('password'),
            'role' => 'operator',
        ]);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->actingAs($user)
            ->get(route('portal'))
            ->assertForbidden();
    }

    #[DataProvider('employeeDestinations')]
    public function test_employee_role_without_guru_profile_is_rejected(
        string $role,
        string $dashboardRoute,
    ): void {
        $user = User::factory()->create([
            'email' => "{$role}-tanpa-profil@example.test",
            'password' => Hash::make('password'),
            'role' => $role,
        ]);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->actingAs($user)
            ->get(route($dashboardRoute))
            ->assertForbidden();
    }

    public static function employeeDestinations(): array
    {
        return [
            'kepala sekolah tanpa profil' => ['kepsek', 'kepsek.dashboard'],
            'guru tanpa profil' => ['guru', 'guru.dashboard'],
        ];
    }

    public function test_guests_are_redirected_to_the_unified_login_from_every_dashboard(): void
    {
        foreach (self::roleDestinations() as [, $dashboardRoute]) {
            $this->get(route($dashboardRoute))
                ->assertRedirect(route('login'));
        }
    }

    public function test_each_role_is_forbidden_from_other_role_dashboards(): void
    {
        [$admin] = $this->account('admin');
        [$kepsek] = $this->account('kepsek');
        [$guru] = $this->account('guru');

        $matrix = [
            [$admin, ['kepsek.dashboard', 'guru.dashboard']],
            [$kepsek, ['admin.dashboard', 'guru.dashboard']],
            [$guru, ['admin.dashboard', 'kepsek.dashboard']],
        ];

        foreach ($matrix as [$user, $blockedRoutes]) {
            foreach ($blockedRoutes as $blockedRoute) {
                $this->actingAs($user)
                    ->get(route($blockedRoute))
                    ->assertForbidden();
            }
        }
    }

    public function test_cross_role_intended_url_cannot_override_role_dispatch(): void
    {
        [$guru] = $this->account('guru');

        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'email' => $guru->email,
            'password' => 'password',
        ])->assertRedirect(route('portal'));

        $this->get(route('portal'))
            ->assertRedirect(route('guru.dashboard'));
    }

    public function test_authenticated_user_can_logout_from_the_unified_portal(): void
    {
        [$user] = $this->account('guru');

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_teacher_and_principal_invitations_use_only_the_unified_login_url(): void
    {
        foreach (['guru', 'kepsek'] as $role) {
            [, $guru] = $this->account($role);

            $html = (new GuruInvitationMail($guru, 'temporary-password'))->render();

            $this->assertStringContainsString(route('login'), $html);
            $this->assertStringNotContainsString(route('guru.login'), $html);
            $this->assertStringNotContainsString('/admin/login', $html);
            $this->assertStringNotContainsString('/kepsek/login', $html);
            $this->assertStringNotContainsString('filament', $html);
            $this->assertStringContainsString('Masuk ke Portal Payroll Sekolah', $html);
        }
    }

    private function account(string $role): array
    {
        $user = User::factory()->create([
            'name' => match ($role) {
                'admin' => 'Admin Portal',
                'kepsek' => 'Kepala Sekolah Portal',
                default => 'Guru Portal',
            },
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make('password'),
            'role' => $role,
        ]);

        if ($role === 'admin') {
            return [$user, null];
        }

        $guru = Guru::create([
            'user_id' => $user->id,
            'kode_guru' => 'GR-PORTAL-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
            'status_pegawai' => 'Tetap',
            'jabatan' => $role === 'kepsek' ? 'Kepala Sekolah' : 'Pengajar',
            'alamat' => 'Brebes',
            'face_descriptor' => array_fill(0, 128, 0.1),
            'face_registered_at' => now(),
        ]);

        return [$user, $guru];
    }
}
