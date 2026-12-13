<?php

namespace Tests\Feature\Phase3;

use App\Enums\ConsultationStatus;
use App\Enums\FollowUpStatus;
use App\Enums\ParticipantStatus;
use App\Enums\PeriodStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\Consultation;
use App\Models\DocumentVersion;
use App\Models\GaspolPeriod;
use App\Models\Lecturer;
use App\Models\Participant;
use App\Models\Registration;
use App\Models\Student;
use App\Models\SupervisionLog;
use App\Models\SupervisorAssignment;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SupervisionFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $adminProdi;

    private User $lecturerUserA;

    private User $lecturerUserB;

    private User $lecturerUserC;

    private Lecturer $lecturerA;

    private Lecturer $lecturerB;

    private Lecturer $lecturerC;

    private User $studentUser;

    private Participant $participant;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('gaspol_private');
        $this->seed(RoleAndPermissionSeeder::class);

        $this->adminProdi = User::factory()->create(['is_active' => true]);
        $this->adminProdi->assignRole(UserRole::AdminProdi->value);

        $this->lecturerUserA = User::factory()->create(['name' => 'Dosen A', 'is_active' => true]);
        $this->lecturerUserA->assignRole(UserRole::DosenPembimbing->value);
        $this->lecturerA = Lecturer::query()->create([
            'user_id' => $this->lecturerUserA->id,
            'nidn' => '0601018001',
            'max_supervisees' => 1,
            'is_active' => true,
        ]);

        $this->lecturerUserB = User::factory()->create(['name' => 'Dosen B', 'is_active' => true]);
        $this->lecturerUserB->assignRole(UserRole::DosenPembimbing->value);
        $this->lecturerB = Lecturer::query()->create([
            'user_id' => $this->lecturerUserB->id,
            'nidn' => '0602028002',
            'max_supervisees' => 5,
            'is_active' => true,
        ]);

        $this->lecturerUserC = User::factory()->create(['name' => 'Dosen C Unassigned', 'is_active' => true]);
        $this->lecturerUserC->assignRole(UserRole::DosenPembimbing->value);
        $this->lecturerC = Lecturer::query()->create([
            'user_id' => $this->lecturerUserC->id,
            'nidn' => '0603038003',
            'max_supervisees' => 5,
            'is_active' => true,
        ]);

        $this->studentUser = User::factory()->create(['name' => 'Mahasiswa Uji', 'is_active' => true]);
        $this->studentUser->assignRole(UserRole::Mahasiswa->value);
        $student = Student::query()->create([
            'user_id' => $this->studentUser->id,
            'nim' => '2205040999',
            'program_studi' => 'Teknik Informatika S1',
            'angkatan' => 2022,
            'semester' => 7,
            'gpa' => 3.70,
        ]);

        $period = GaspolPeriod::query()->create([
            'code' => 'GASPOL-F3',
            'name' => 'GASPOL Batch F3',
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
            'registration_code' => 'REG-F3-001',
            'research_topic' => 'Optimasi Klasifikasi Citra Medis',
            'publication_plan' => 'Submit ke jurnal Sinta 2.',
            'status' => RegistrationStatus::Accepted,
        ]);

        $this->participant = Participant::query()->create([
            'period_id' => $period->id,
            'registration_id' => $registration->id,
            'student_id' => $student->id,
            'status' => ParticipantStatus::Active,
            'enrolled_at' => now(),
        ]);
    }

    public function test_admin_can_manage_lecturers_assign_and_replace_supervisor_with_reason_and_quota_check(): void
    {
        // Admin creates a new lecturer account
        $this->actingAs($this->adminProdi)->post(route('lecturers.store'), [
            'name' => 'Dr. Baru, M.Kom.',
            'email' => 'dosen.baru.f3@unimma.ac.id',
            'nidn' => '0699999999',
            'expertise' => 'Data Science',
            'max_supervisees' => 6,
            'is_active' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('lecturers', ['nidn' => '0699999999']);

        // Assign Lecturer A (quota 1) -> transitions participant to Mentoring
        $this->actingAs($this->adminProdi)->post(route('supervisors.assign', $this->participant), [
            'lecturer_id' => $this->lecturerA->id,
            'role_type' => 'primary',
        ])->assertRedirect();

        $this->participant->refresh();
        $this->assertSame(ParticipantStatus::Mentoring, $this->participant->status);

        // Replacing without valid change_reason fails
        $this->actingAs($this->adminProdi)->put(route('supervisors.replace', $this->participant), [
            'new_lecturer_id' => $this->lecturerB->id,
            'role_type' => 'primary',
            'change_reason' => 'singkat',
        ])->assertSessionHasErrors('change_reason');

        // Replace Lecturer A -> Lecturer B with valid reason preserves history
        $this->actingAs($this->adminProdi)->put(route('supervisors.replace', $this->participant), [
            'new_lecturer_id' => $this->lecturerB->id,
            'role_type' => 'primary',
            'change_reason' => 'Penyesuaian kesesuaian bidang riset Computer Vision dan beban tugas.',
        ])->assertRedirect();

        $this->assertDatabaseHas('supervisor_assignments', [
            'participant_id' => $this->participant->id,
            'lecturer_id' => $this->lecturerA->id,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('supervisor_assignments', [
            'participant_id' => $this->participant->id,
            'lecturer_id' => $this->lecturerB->id,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'supervisor.changed',
        ]);
    }

    public function test_consultation_logbook_manuscript_upload_and_lecturer_anti_idor(): void
    {
        // Assign Lecturer B as active supervisor
        SupervisorAssignment::query()->create([
            'participant_id' => $this->participant->id,
            'lecturer_id' => $this->lecturerB->id,
            'role_type' => 'primary',
            'is_active' => true,
            'assigned_by' => $this->adminProdi->id,
            'assigned_at' => now(),
        ]);

        // 1. Mahasiswa proposes consultation to Lecturer B
        $this->actingAs($this->studentUser)->post(route('consultations.store'), [
            'participant_id' => $this->participant->id,
            'lecturer_id' => $this->lecturerB->id,
            'scheduled_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'mode' => 'online',
            'location_or_link' => 'https://meet.google.com/abc-defg-hij',
            'topic' => 'Review Metodologi Penelitian',
        ])->assertRedirect();

        $consultation = Consultation::query()->firstOrFail();
        $this->assertSame(ConsultationStatus::Requested, $consultation->status);

        // 2. Unassigned Lecturer C is blocked (403) from responding or viewing participant
        $this->actingAs($this->lecturerUserC)
            ->patch(route('consultations.respond', $consultation), ['status' => ConsultationStatus::Approved->value])
            ->assertForbidden();

        $this->actingAs($this->lecturerUserC)
            ->get(route('participants.show', $this->participant))
            ->assertForbidden();

        // 3. Assigned Lecturer B approves consultation
        $this->actingAs($this->lecturerUserB)
            ->patch(route('consultations.respond', $consultation), [
                'status' => ConsultationStatus::Approved->value,
                'lecturer_notes' => 'Siapkan draft bab metode.',
            ])->assertRedirect();

        $consultation->refresh();
        $this->assertSame(ConsultationStatus::Approved, $consultation->status);

        // 4. Assigned Lecturer B records supervision logbook
        $this->actingAs($this->lecturerUserB)->post(route('supervision-logs.store'), [
            'participant_id' => $this->participant->id,
            'consultation_id' => $consultation->id,
            'consultation_date' => now()->toDateString(),
            'media_or_location' => 'Google Meet',
            'topic' => 'Evaluasi Draft Bab 1-3',
            'supervisor_notes' => 'Struktur baik, tambahkan pembanding baseline.',
            'action_items' => 'Perbaiki tabel perbandingan eksperimen dalam 7 hari.',
            'target_completion_date' => now()->addDays(7)->toDateString(),
            'follow_up_status' => FollowUpStatus::NeedsRevision->value,
        ])->assertRedirect();

        $log = SupervisionLog::query()->firstOrFail();
        $consultation->refresh();
        $this->assertSame(ConsultationStatus::Completed, $consultation->status);

        // 5. Mahasiswa submits follow-up with private manuscript PDF
        $manuscript = UploadedFile::fake()->create('draft-revisi-v1.pdf', 200, 'application/pdf');
        $this->actingAs($this->studentUser)->post(route('supervision-logs.follow-up', $log), [
            'student_follow_up_note' => 'Tabel perbandingan baseline sudah ditambahkan pada Bagian 3.2.',
            'follow_up_status' => FollowUpStatus::Completed->value,
            'document_title' => 'Draft Artikel Revisi Bab 3',
            'manuscript' => $manuscript,
        ])->assertRedirect();

        $doc = DocumentVersion::query()->where('category', 'manuscript')->firstOrFail();
        Storage::disk('gaspol_private')->assertExists($doc->stored_path);

        // 6. Assigned Lecturer B CAN download manuscript; Unassigned Lecturer C gets 403
        $this->actingAs($this->lecturerUserB)
            ->get(route('documents.download', $doc))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($this->lecturerUserC)
            ->get(route('documents.download', $doc))
            ->assertForbidden();
    }
}
