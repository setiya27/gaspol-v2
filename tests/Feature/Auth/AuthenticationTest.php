<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
    }

    public function test_guest_is_redirected_to_login_from_dashboard(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('login'));
    }

    public function test_active_user_can_authenticate_and_audit_log_is_recorded(): void
    {
        $user = User::factory()->create([
            'password' => 'Gaspol123!',
            'is_active' => true,
        ]);
        $user->assignRole(UserRole::Mahasiswa->value);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'Gaspol123!',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard'));

        $user->refresh();
        $this->assertNotNull($user->last_login_at);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'auth.login',
            'module' => 'auth',
        ]);
    }

    public function test_user_cannot_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'password' => 'Gaspol123!',
            'is_active' => true,
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'SalahPassword!',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
    }

    public function test_inactive_user_cannot_authenticate(): void
    {
        $user = User::factory()->inactive()->create([
            'password' => 'Gaspol123!',
        ]);
        $user->assignRole(UserRole::Mahasiswa->value);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'Gaspol123!',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_deactivated_user_is_logged_out_by_active_middleware(): void
    {
        $user = User::factory()->inactive()->create();
        $user->assignRole(UserRole::Mahasiswa->value);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_logout_and_audit_log_is_recorded(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole(UserRole::DosenPembimbing->value);

        $response = $this->actingAs($user)->post(route('logout'));

        $this->assertGuest();
        $response->assertRedirect(route('login'));

        $this->assertTrue(
            AuditLog::query()
                ->where('user_id', $user->id)
                ->where('action', 'auth.logout')
                ->exists(),
        );
    }
}
