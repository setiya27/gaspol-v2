<?php

namespace Tests\Feature\Phase5;

use App\Enums\ParticipantStatus;
use App\Enums\PeriodStatus;
use App\Enums\ReadinessStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\DocumentVersion;
use App\Models\GaspolPeriod;
use App\Models\Lecturer;
use App\Models\Participant;
use App\Models\ReadinessChecklist;
use App\Models\ReadinessTemplate;
use App\Models\Registration;
use App\Models\Student;
use App\Models\SupervisorAssignment;
use App\Models\User;
use Database\Seeders\ReadinessTemplateSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReadinessFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $adminProdi;

    private User $studentUser;

    private User $otherStudentUser;

    private User $assignedLecturerUser;

    private User $otherLecturerUser;

    private Participant $participant;

    private ReadinessTemplate $template;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('gaspol_private');
        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(ReadinessTemplateSeeder::class);

        $this->template = ReadinessTemplate::query()->where('code', 'UNIMMA-PUB-2025-V1')->firstOrFail();

        $this->adminProdi = User::factory()->create(['is_active' => true]);
        $this->adminProdi->assignRole(UserRole::AdminProdi->value);

        $this->studentUser = User::factory()->create(['is_active' => true]);
        $this->studentUser->assignRole(UserRole::Mahasiswa->value);
        $student = Student::query()->create([
            'user_id' => $this->studentUser->id,
            'nim' => '2205040501',
            'program_studi' => 'Teknik Informatika S1',
            'angkatan' => 2022,
            'semester' => 7,
            'gpa' => 3.85,
        ]);

        $this->otherStudentUser = User::factory()->create(['is_active' => true]);
        $this->otherStudentUser->assignRole(UserRole::Mahasiswa->value);
        Student::query()->create([
            'user_id' => $this->otherStudentUser->id,
            'nim' => '2205040502',
            'program_studi' => 'Teknik Informatika S1',
            'angkatan' => 2022,
            'semester' => 7,
            'gpa' => 3.40,
        ]);

        $this->assignedLecturerUser = User::factory()->create(['is_active' => true]);
        $this->assignedLecturerUser->assignRole(UserRole::DosenPembimbing->value);
        $assignedLecturer = Lecturer::query()->create([
            'user_id' => $this->assignedLecturerUser->id,
            'nidn' => '0655550001',
            'max_supervisees' => 10,
            'is_active' => true,
        ]);

        $this->otherLecturerUser = User::factory()->create(['is_active' => true]);
        $this->otherLecturerUser->assignRole(UserRole::DosenPembimbing->value);
        Lecturer::query()->create([
            'user_id' => $this->otherLecturerUser->id,
            'nidn' => '0655550002',
            'max_supervisees' => 10,
            'is_active' => true,
        ]);

        $period = GaspolPeriod::query()->create([
            'code' => 'GASPOL-F5',
            'name' => 'GASPOL Batch F5',
            'academic_year' => '2026/2027',
            'semester_type' => 'ganjil',
            'registration_open_at' => now()->subDays(5),
            'registration_close_at' => now()->addDays(15),
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(4)->toDateString(),
            'status' => PeriodStatus::Ongoing,
            'is_archived' => false,
        ]);

        $registration = Registration::query()->create([
            'period_id' => $period->id,
            'student_id' => $student->id,
            'registration_code' => 'REG-F5-001',
            'research_topic' => 'Optimasi NLP Bahasa Indonesia',
            'publication_plan' => 'Publikasi Sinta 2.',
            'status' => RegistrationStatus::Accepted,
        ]);

        $this->participant = Participant::query()->create([
            'period_id' => $period->id,
            'registration_id' => $registration->id,
            'student_id' => $student->id,
            'status' => ParticipantStatus::Mentoring,
            'enrolled_at' => now(),
        ]);

        SupervisorAssignment::query()->create([
            'participant_id' => $this->participant->id,
            'lecturer_id' => $assignedLecturer->id,
            'role_type' => 'primary',
            'is_active' => true,
            'assigned_by' => $this->adminProdi->id,
            'assigned_at' => now(),
        ]);
    }

    public function test_official_template_is_seeded_and_admin_can_create_new_version(): void
    {
        $this->assertSame('Form/Unimma/STD/04.01-03.01', $this->template->policy_reference);
        $this->assertSame(6, $this->template->items()->count());

        $this->actingAs($this->adminProdi)->post(route('admin.readiness-templates.store'), [
            'code' => 'UNIMMA-PUB-2026-V2',
            'name' => 'Checklist Pedoman 2026',
            'policy_reference' => 'Form/Unimma/STD/04.01-03.01',
            'version' => '2026.1',
            'category' => 'publikasi_ilmiah',
            'is_active' => true,
            'items' => [
                ['code' => 'CHK-01', 'label' => 'Kriteria Jurnal Sinta 1/2', 'is_required' => true],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('readiness_templates', ['code' => 'UNIMMA-PUB-2026-V2']);

        $this->actingAs($this->studentUser)
            ->get(route('admin.readiness-templates.index'))
            ->assertForbidden();
    }

    public function test_readiness_checklist_lifecycle_evidence_evaluation_mbkm_report_and_anti_idor(): void
    {
        // 1. Mahasiswa initializes checklist
        $this->actingAs($this->studentUser)->post(route('readiness.initialize', $this->participant), [
            'template_id' => $this->template->id,
        ])->assertRedirect();

        $checklist = ReadinessChecklist::query()->with('items')->firstOrFail();
        $this->assertSame(ReadinessStatus::NotEvaluated, $checklist->status);
        $this->assertCount(6, $checklist->items);

        // 2. Mahasiswa uploads private Turnitin proof on CHK-04
        $turnitinItem = $checklist->items->firstWhere('item_code_snapshot', 'CHK-04');
        $pdf = UploadedFile::fake()->create('hasil-turnitin-12persen.pdf', 140, 'application/pdf');

        $this->actingAs($this->studentUser)->post(route('readiness.item.evidence', $turnitinItem), [
            'student_evidence_note' => 'Hasil pemeriksaan kemiripan 12% (memenuhi batas maksimal 25%).',
            'evidence_file' => $pdf,
        ])->assertRedirect();

        $doc = DocumentVersion::query()->where('category', 'readiness_evidence')->firstOrFail();
        Storage::disk('gaspol_private')->assertExists($doc->stored_path);

        // 3. Cannot mark ReadyToApply if any required item is not fulfilled
        $incompleteItems = $checklist->items->map(static fn ($it): array => [
            'id' => $it->id,
            'is_fulfilled' => $it->item_code_snapshot !== 'CHK-06',
            'reviewer_note' => null,
        ])->all();

        $this->actingAs($this->assignedLecturerUser)->patch(route('readiness.evaluate', $checklist), [
            'status' => ReadinessStatus::ReadyToApply->value,
            'recommendation_notes' => 'Coba tandai siap',
            'items' => $incompleteItems,
        ])->assertSessionHasErrors('status');

        // 4. All required items fulfilled -> ReadyToApply succeeds and syncs Participant status
        $allFulfilled = $checklist->items->map(static fn ($it): array => [
            'id' => $it->id,
            'is_fulfilled' => true,
            'reviewer_note' => 'Sesuai pedoman',
        ])->all();

        $this->actingAs($this->assignedLecturerUser)->patch(route('readiness.evaluate', $checklist), [
            'status' => ReadinessStatus::ReadyToApply->value,
            'recommendation_notes' => 'Siap melanjutkan pengajuan formal melalui MBKM UNIMMA.',
            'items' => $allFulfilled,
        ])->assertRedirect();

        $checklist->refresh();
        $this->participant->refresh();
        $this->assertSame(ReadinessStatus::ReadyToApply, $checklist->status);
        $this->assertSame(ParticipantStatus::ReadyForRecognition, $this->participant->status);

        // 5. Mahasiswa records internal monitoring report of MBKM submission
        $this->actingAs($this->studentUser)->patch(route('readiness.report-mbkm', $checklist), [
            'mbkm_reported_at' => now()->toDateString(),
            'mbkm_notes' => 'Sudah mengajukan penyetaraan TA melalui https://mbkm.unimma.ac.id/.',
        ])->assertRedirect();

        $checklist->refresh();
        $this->participant->refresh();
        $this->assertSame(ReadinessStatus::ReportedToMbkm, $checklist->status);
        $this->assertSame(ParticipantStatus::MbkmReported, $this->participant->status);

        // 6. Anti-IDOR checks
        $this->actingAs($this->assignedLecturerUser)
            ->get(route('documents.download', $doc))
            ->assertOk();

        $this->actingAs($this->otherStudentUser)
            ->get(route('documents.download', $doc))
            ->assertForbidden();

        $this->actingAs($this->otherLecturerUser)
            ->patch(route('readiness.evaluate', $checklist), [
                'status' => ReadinessStatus::NotReady->value,
                'items' => $allFulfilled,
            ])
            ->assertForbidden();

        $this->actingAs($this->otherLecturerUser)
            ->get(route('documents.download', $doc))
            ->assertForbidden();
    }
}
