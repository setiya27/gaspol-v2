<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\InitialUserSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InertiaPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(InitialUserSeeder::class);
    }

    public function test_login_page_renders_expected_inertia_component_and_config(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->where('appConfig.mbkm_url', 'https://mbkm.unimma.ac.id/')
                ->where('appConfig.policy_reference', 'Form/Unimma/STD/04.01-03.01')
            );
    }

    public function test_super_admin_can_render_all_phase_one_inertia_pages_with_live_mysql_data(): void
    {
        $superAdmin = User::query()->where('email', 'superadmin@gaspol.unimma.ac.id')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('canViewAdminMetrics', true)
                ->where('stats.total_users', 6)
                ->where('stats.active_users', 6)
                ->where('stats.total_roles', 6)
                ->has('roleDistribution', 6)
            );

        $this->actingAs($superAdmin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Users/Index')
                ->where('summary.total', 6)
                ->has('users.data', 6)
                ->has('roles', 6)
            );

        $this->actingAs($superAdmin)
            ->get(route('admin.roles.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Roles/Index')
                ->has('roles', 6)
            );

        $this->actingAs($superAdmin)
            ->get(route('admin.audit-logs.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AuditLogs/Index')
                ->has('logs.data')
            );

        $this->actingAs($superAdmin)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile/Edit')
                ->where('profile.email', 'superadmin@gaspol.unimma.ac.id')
            );
    }

    public function test_mahasiswa_dashboard_hides_admin_metrics_and_audit_logs(): void
    {
        $student = User::query()->where('email', 'mahasiswa.ti@gaspol.unimma.ac.id')->firstOrFail();

        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('canViewAdminMetrics', false)
                ->where('canViewAuditLogs', false)
                ->where('auth.user.primary_role', UserRole::Mahasiswa->value)
            );
    }
}
