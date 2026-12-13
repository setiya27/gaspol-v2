<?php

namespace Tests\Feature\Phase6;

use App\Enums\ParticipantStatus;
use App\Enums\PeriodStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\GaspolPeriod;
use App\Models\Participant;
use App\Models\Registration;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\PublicationStatusSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardReportNotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $adminProdi;

    private User $facultyLeader;

    private User $studentUser;

    private Student $student;

    private GaspolPeriod $period;

    private Participant $participant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(PublicationStatusSeeder::class);

        $this->adminProdi = User::factory()->create(['is_active' => true]);
        $this->adminProdi->assignRole(UserRole::AdminProdi->value);

        $this->facultyLeader = User::factory()->create(['is_active' => true]);
        $this->facultyLeader->assignRole(UserRole::PimpinanFakultas->value);

        $this->studentUser = User::factory()->create(['is_active' => true]);
        $this->studentUser->assignRole(UserRole::Mahasiswa->value);

        $this->student = Student::query()->create([
            'user_id' => $this->studentUser->id,
            'nim' => '2205040601',
            'program_studi' => 'Teknik Informatika S1',
            'angkatan' => 2022,
            'semester' => 7,
            'kelas' => 'TI-7A',
            'gpa' => 3.78,
        ]);

        $this->period = GaspolPeriod::query()->create([
            'code' => 'GASPOL-F6',
            'name' => 'GASPOL Batch F6',
            'academic_year' => '2026/2027',
            'semester_type' => 'ganjil',
            'registration_open_at' => now()->subDays(25),
            'registration_close_at' => now()->addDays(15),
            'start_date' => now()->subDays(25)->toDateString(),
            'end_date' => now()->addMonths(4)->toDateString(),
            'status' => PeriodStatus::Open,
            'is_archived' => false,
        ]);

        $registration = Registration::query()->create([
            'period_id' => $this->period->id,
            'student_id' => $this->student->id,
            'registration_code' => 'REG-F6-001',
            'research_topic' => 'Sistem Deteksi Plagiasi Semantik',
            'publication_plan' => 'Submit ke Sinta 2.',
            'status' => RegistrationStatus::Accepted,
        ]);

        $this->participant = Participant::query()->create([
            'period_id' => $this->period->id,
            'registration_id' => $registration->id,
            'student_id' => $this->student->id,
            'status' => ParticipantStatus::Mentoring,
            'enrolled_at' => now()->subDays(20),
            'last_progress_at' => now()->subDays(20),
        ]);
    }

    public function test_dashboard_analytics_supports_all_filters_and_returns_live_mysql_metrics(): void
    {
        $this->actingAs($this->adminProdi)
            ->get(route('dashboard', [
                'period_id' => $this->period->id,
                'angkatan' => 2022,
                'kelas' => 'TI-7A',
                'participant_status' => ParticipantStatus::Mentoring->value,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('programMetrics.registrants', 1)
                ->where('programMetrics.mentoring_participants', 1)
                ->has('publicationStatusChart', 13)
                ->has('periodTrend', 1)
            );
    }

    public function test_inactivity_reminder_command_and_notification_center_flow(): void
    {
        $this->artisan('gaspol:send-inactivity-reminders --days=14')
            ->assertExitCode(0);

        $this->assertSame(1, $this->studentUser->unreadNotifications()->count());

        $this->actingAs($this->studentUser)
            ->get(route('notifications.index'))
            ->assertOk();

        $this->actingAs($this->studentUser)
            ->patch(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertSame(0, $this->studentUser->fresh()->unreadNotifications()->count());
    }

    public function test_all_ten_reports_pdf_and_excel_exports_and_rbac_enforcement(): void
    {
        $reportKeys = [
            'registrations',
            'selection_results',
            'by_supervisor',
            'supervision_summary',
            'publication_progress',
            'at_risk_participants',
            'ready_for_recognition',
            'mbkm_reported',
            'period_recap',
            'graduation_contribution',
        ];

        foreach ($reportKeys as $key) {
            $this->actingAs($this->facultyLeader)
                ->get(route('reports.index', ['report_type' => $key]))
                ->assertOk();
        }

        // Export real PDF & real XLSX
        $pdfResponse = $this->actingAs($this->adminProdi)
            ->get(route('reports.export.pdf', ['report_type' => 'period_recap']));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));

        $excelResponse = $this->actingAs($this->adminProdi)
            ->get(route('reports.export.excel', ['report_type' => 'period_recap']));
        $excelResponse->assertOk();

        $this->assertDatabaseHas('audit_logs', ['action' => 'report.exported_pdf']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'report.exported_excel']);

        // Admin can update limited graduation status for Report #10; Pimpinan Fakultas & Mahasiswa get 403
        $this->actingAs($this->adminProdi)
            ->patch(route('admin.students.graduation', $this->student), [
                'graduation_status' => 'lulus',
                'graduated_at' => now()->toDateString(),
                'is_on_time_graduation' => true,
            ])
            ->assertRedirect();

        $this->student->refresh();
        $this->assertTrue($this->student->is_on_time_graduation);

        $this->actingAs($this->facultyLeader)
            ->patch(route('admin.students.graduation', $this->student), [
                'graduation_status' => 'lulus',
                'is_on_time_graduation' => true,
            ])
            ->assertForbidden();

        $this->actingAs($this->studentUser)
            ->get(route('reports.index'))
            ->assertForbidden();

        $this->actingAs($this->studentUser)
            ->get(route('reports.export.pdf'))
            ->assertForbidden();
    }
}
