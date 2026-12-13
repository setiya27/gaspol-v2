<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);

        $this->superAdmin = User::factory()->create(['is_active' => true]);
        $this->superAdmin->assignRole(UserRole::SuperAdmin->value);
    }

    public function test_super_admin_can_view_and_filter_users_index(): void
    {
        $student = User::factory()->create(['name' => 'Budi Mahasiswa', 'is_active' => true]);
        $student->assignRole(UserRole::Mahasiswa->value);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.users.index', [
            'search' => 'Budi',
            'role' => UserRole::Mahasiswa->value,
            'status' => 'active',
        ]));

        $response->assertStatus(200);
    }

    public function test_non_super_admin_roles_cannot_access_user_management(): void
    {
        $forbiddenRoles = [
            UserRole::AdminProdi,
            UserRole::Kaprodi,
            UserRole::DosenPembimbing,
            UserRole::Mahasiswa,
            UserRole::PimpinanFakultas,
        ];

        foreach ($forbiddenRoles as $role) {
            $user = User::factory()->create(['is_active' => true]);
            $user->assignRole($role->value);

            $this->actingAs($user)
                ->get(route('admin.users.index'))
                ->assertForbidden();
        }
    }

    public function test_super_admin_can_create_update_toggle_and_delete_user(): void
    {
        // Create
        $createResponse = $this->actingAs($this->superAdmin)->post(route('admin.users.store'), [
            'name' => 'Dosen Baru',
            'email' => 'dosen.baru@unimma.ac.id',
            'phone' => '081234567890',
            'password' => 'Gaspol123!',
            'password_confirmation' => 'Gaspol123!',
            'role' => UserRole::DosenPembimbing->value,
            'is_active' => true,
        ]);

        $createResponse->assertRedirect();
        $created = User::query()->where('email', 'dosen.baru@unimma.ac.id')->firstOrFail();
        $this->assertTrue($created->hasRole(UserRole::DosenPembimbing->value));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.created',
            'auditable_id' => $created->id,
        ]);

        // Update
        $this->actingAs($this->superAdmin)->put(route('admin.users.update', $created), [
            'name' => 'Dosen Baru Updated',
            'email' => 'dosen.baru@unimma.ac.id',
            'phone' => '081299999999',
            'role' => UserRole::Kaprodi->value,
            'is_active' => true,
        ])->assertRedirect();

        $created->refresh();
        $this->assertSame('Dosen Baru Updated', $created->name);
        $this->assertTrue($created->hasRole(UserRole::Kaprodi->value));

        // Toggle active
        $this->actingAs($this->superAdmin)
            ->patch(route('admin.users.toggle-active', $created))
            ->assertRedirect();

        $created->refresh();
        $this->assertFalse($created->is_active);

        // Delete
        $this->actingAs($this->superAdmin)
            ->delete(route('admin.users.destroy', $created))
            ->assertRedirect();

        $this->assertDatabaseMissing('users', ['id' => $created->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.deleted',
            'auditable_id' => $created->id,
        ]);
    }

    public function test_super_admin_cannot_deactivate_or_delete_own_account(): void
    {
        $this->actingAs($this->superAdmin)
            ->patch(route('admin.users.toggle-active', $this->superAdmin))
            ->assertSessionHasErrors('user');

        $this->actingAs($this->superAdmin)
            ->delete(route('admin.users.destroy', $this->superAdmin))
            ->assertSessionHasErrors('user');

        $this->superAdmin->refresh();
        $this->assertTrue($this->superAdmin->is_active);
    }
}
