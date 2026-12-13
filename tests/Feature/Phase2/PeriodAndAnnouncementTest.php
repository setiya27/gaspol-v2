<?php

namespace Tests\Feature\Phase2;

use App\Enums\PeriodStatus;
use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\GaspolPeriod;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeriodAndAnnouncementTest extends TestCase
{
    use RefreshDatabase;

    private User $adminProdi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);

        $this->adminProdi = User::factory()->create(['is_active' => true]);
        $this->adminProdi->assignRole(UserRole::AdminProdi->value);
    }

    public function test_admin_prodi_can_create_update_and_archive_gaspol_period(): void
    {
        $this->actingAs($this->adminProdi)->post(route('periods.store'), [
            'code' => 'GASPOL-2026-GENAP',
            'name' => 'GASPOL Batch Genap 2026/2027',
            'academic_year' => '2026/2027',
            'semester_type' => 'genap',
            'registration_open_at' => now()->subDay()->format('Y-m-d H:i:s'),
            'registration_close_at' => now()->addDays(20)->format('Y-m-d H:i:s'),
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(4)->toDateString(),
            'quota' => 40,
            'min_semester' => 5,
            'min_gpa' => 3.00,
            'status' => PeriodStatus::Open->value,
            'description' => 'Periode batch genap.',
        ])->assertRedirect();

        $period = GaspolPeriod::query()->where('code', 'GASPOL-2026-GENAP')->firstOrFail();
        $this->assertTrue($period->isAcceptingRegistrations());

        $this->actingAs($this->adminProdi)
            ->patch(route('periods.archive', $period))
            ->assertRedirect();

        $period->refresh();
        $this->assertTrue($period->is_archived);
        $this->assertSame(PeriodStatus::Closed, $period->status);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'period.archived',
            'auditable_id' => $period->id,
        ]);
    }

    public function test_non_managers_cannot_manage_periods_or_announcements(): void
    {
        $restricted = [UserRole::Kaprodi, UserRole::DosenPembimbing, UserRole::Mahasiswa, UserRole::PimpinanFakultas];

        foreach ($restricted as $role) {
            $user = User::factory()->create(['is_active' => true]);
            $user->assignRole($role->value);

            $this->actingAs($user)->get(route('periods.index'))->assertOk();
            $this->actingAs($user)->post(route('periods.store'), [])->assertForbidden();
            $this->actingAs($user)->post(route('announcements.store'), [])->assertForbidden();
        }
    }

    public function test_admin_prodi_can_crud_announcements(): void
    {
        $this->actingAs($this->adminProdi)->post(route('announcements.store'), [
            'title' => 'Jadwal Sosialisasi GASPOL',
            'content' => 'Sosialisasi dilaksanakan hari Jumat pukul 09.00 WIB.',
            'target_roles' => [UserRole::Mahasiswa->value],
            'is_pinned' => true,
        ])->assertRedirect();

        $announcement = Announcement::query()->where('title', 'Jadwal Sosialisasi GASPOL')->firstOrFail();

        $this->actingAs($this->adminProdi)->put(route('announcements.update', $announcement), [
            'title' => 'Jadwal Sosialisasi GASPOL (Diperbarui)',
            'content' => 'Sosialisasi dipindah pukul 13.00 WIB.',
            'target_roles' => [],
            'is_pinned' => false,
        ])->assertRedirect();

        $announcement->refresh();
        $this->assertSame('Jadwal Sosialisasi GASPOL (Diperbarui)', $announcement->title);

        $this->actingAs($this->adminProdi)
            ->delete(route('announcements.destroy', $announcement))
            ->assertRedirect();

        $this->assertDatabaseMissing('announcements', ['id' => $announcement->id]);
    }
}
