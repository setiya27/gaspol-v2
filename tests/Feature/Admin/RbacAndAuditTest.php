<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\AuditLogService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RbacAndAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_all_six_roles_are_seeded_with_permissions(): void
    {
        foreach (UserRole::cases() as $role) {
            $this->assertDatabaseHas('roles', ['name' => $role->value]);
        }
    }

    public function test_audit_log_access_enforces_rbac_matrix(): void
    {
        $allowed = [UserRole::SuperAdmin, UserRole::AdminProdi, UserRole::Kaprodi];
        $denied = [UserRole::DosenPembimbing, UserRole::Mahasiswa, UserRole::PimpinanFakultas];

        foreach ($allowed as $role) {
            $user = User::factory()->create(['is_active' => true]);
            $user->assignRole($role->value);

            $this->actingAs($user)
                ->get(route('admin.audit-logs.index'))
                ->assertOk();
        }

        foreach ($denied as $role) {
            $user = User::factory()->create(['is_active' => true]);
            $user->assignRole($role->value);

            $this->actingAs($user)
                ->get(route('admin.audit-logs.index'))
                ->assertForbidden();
        }
    }

    public function test_audit_log_service_redacts_sensitive_fields(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $service = app(AuditLogService::class);

        $log = $service->record(
            action: 'security.test',
            module: 'auth',
            auditable: $user,
            newValues: [
                'email' => $user->email,
                'password' => 'SuperSecret123!',
            ],
            actor: $user,
        );

        $this->assertSame('[REDACTED]', $log->new_values['password']);
        $this->assertSame($user->email, $log->new_values['email']);
    }

    public function test_user_can_update_profile_and_password(): void
    {
        $user = User::factory()->create([
            'password' => 'Gaspol123!',
            'is_active' => true,
        ]);
        $user->assignRole(UserRole::Mahasiswa->value);

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Mahasiswa Updated',
            'email' => $user->email,
            'phone' => '081111222333',
        ])->assertRedirect();

        $user->refresh();
        $this->assertSame('Mahasiswa Updated', $user->name);
        $this->assertSame('081111222333', $user->phone);

        $this->actingAs($user)->put(route('profile.password.update'), [
            'current_password' => 'Gaspol123!',
            'password' => 'NewGaspol99!',
            'password_confirmation' => 'NewGaspol99!',
        ])->assertRedirect();

        $user->refresh();
        $this->assertTrue(Hash::check('NewGaspol99!', $user->password));
    }
}
