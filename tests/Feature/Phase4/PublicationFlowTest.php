<?php

namespace Tests\Feature\Phase4;

use App\Enums\AuthorshipRole;
use App\Enums\ParticipantStatus;
use App\Enums\PeriodStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\DocumentVersion;
use App\Models\GaspolPeriod;
use App\Models\Lecturer;
use App\Models\Participant;
use App\Models\Publication;
use App\Models\PublicationStatus;
use App\Models\Registration;
use App\Models\Student;
use App\Models\SupervisorAssignment;
use App\Models\User;
use Database\Seeders\PublicationStatusSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicationFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $adminProdi;

    private User $studentUser;

    private User $otherStudentUser;

    private User $assignedLecturerUser;

    private User $otherLecturerUser;

    private Participant $participant;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('gaspol_private');
        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(PublicationStatusSeeder::class);

        $this->adminProdi = User::factory()->create(['is_active' => true]);
        $this->adminProdi->assignRole(UserRole::AdminProdi->value);

        $this->studentUser = User::factory()->create(['is_active' => true]);
        $this->studentUser->assignRole(UserRole::Mahasiswa->value);
        $student = Student::query()->create([
            'user_id' => $this->studentUser->id,
            'nim' => '2205040401',
            'program_studi' => 'Teknik Informatika S1',
            'angkatan' => 2022,
            'semester' => 7,
            'gpa' => 3.80,
        ]);

        $this->otherStudentUser = User::factory()->create(['is_active' => true]);
        $this->otherStudentUser->assignRole(UserRole::Mahasiswa->value);
        Student::query()->create([
            'user_id' => $this->otherStudentUser->id,
            'nim' => '2205040402',
            'program_studi' => 'Teknik Informatika S1',
            'angkatan' => 2022,
            'semester' => 7,
            'gpa' => 3.50,
        ]);

        $this->assignedLecturerUser = User::factory()->create(['is_active' => true]);
        $this->assignedLecturerUser->assignRole(UserRole::DosenPembimbing->value);
        $assignedLecturer = Lecturer::query()->create([
            'user_id' => $this->assignedLecturerUser->id,
            'nidn' => '0644440001',
            'max_supervisees' => 10,
            'is_active' => true,
        ]);

        $this->otherLecturerUser = User::factory()->create(['is_active' => true]);
        $this->otherLecturerUser->assignRole(UserRole::DosenPembimbing->value);
        Lecturer::query()->create([
            'user_id' => $this->otherLecturerUser->id,
            'nidn' => '0644440002',
            'max_supervisees' => 10,
            'is_active' => true,
        ]);

        $period = GaspolPeriod::query()->create([
            'code' => 'GASPOL-F4',
            'name' => 'GASPOL Batch F4',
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
            'registration_code' => 'REG-F4-001',
            'research_topic' => 'Sistem Rekomendasi Adaptif',
            'publication_plan' => 'Publikasi di jurnal Sinta 2.',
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

    public function test_thirteen_default_prd_statuses_are_seeded_and_admin_can_configure(): void
    {
        $this->assertSame(13, PublicationStatus::query()->count());

        $this->actingAs($this->adminProdi)->post(route('admin.publication-statuses.store'), [
            'code' => 'camera_ready',
            'name' => 'Camera Ready',
            'sort_order' => 14,
            'color_badge' => 'emerald',
            'is_terminal' => false,
            'is_active' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('publication_statuses', ['code' => 'camera_ready']);

        $this->actingAs($this->studentUser)
            ->get(route('admin.publication-statuses.index'))
            ->assertForbidden();
    }

    public function test_multi_publication_status_history_evidence_upload_and_anti_idor(): void
    {
        // 1. Mahasiswa saves research profile
        $this->actingAs($this->studentUser)->put(route('research-profiles.upsert', $this->participant), [
            'research_topic' => 'Hybrid Deep Learning untuk Prediksi Cuaca Lokal',
            'research_field' => 'Artificial Intelligence',
            'target_output_type' => 'jurnal_nasional_sinta',
            'target_submission_date' => now()->addMonth()->toDateString(),
        ])->assertRedirect();

        $this->assertDatabaseHas('research_profiles', ['participant_id' => $this->participant->id]);

        $drafting = PublicationStatus::query()->where('code', 'drafting')->firstOrFail();
        $submitted = PublicationStatus::query()->where('code', 'submitted')->firstOrFail();
        $accepted = PublicationStatus::query()->where('code', 'accepted')->firstOrFail();

        // 2. Mahasiswa records 2 publications (multi-article support)
        $draftPdf = UploadedFile::fake()->create('artikel-1-draft.pdf', 180, 'application/pdf');
        $this->actingAs($this->studentUser)->post(route('publications.store'), [
            'participant_id' => $this->participant->id,
            'title' => 'Artikel Pertama Sinta 2',
            'output_category' => 'artikel_jurnal',
            'venue_name' => 'Jurnal RESTI',
            'venue_type' => 'jurnal_nasional',
            'publisher' => 'IAII',
            'claimed_indexation' => 'Sinta 2',
            'authorship_role' => AuthorshipRole::FirstAuthor->value,
            'similarity_percentage' => 14.5,
            'publication_status_id' => $drafting->id,
            'evidence_file' => $draftPdf,
        ])->assertRedirect();

        $this->actingAs($this->studentUser)->post(route('publications.store'), [
            'participant_id' => $this->participant->id,
            'title' => 'Artikel Kedua Konferensi',
            'output_category' => 'prosiding',
            'venue_name' => 'ICICoS',
            'venue_type' => 'konferensi',
            'authorship_role' => AuthorshipRole::FirstAuthor->value,
            'publication_status_id' => $drafting->id,
        ])->assertRedirect();

        $this->assertSame(2, Publication::query()->where('participant_id', $this->participant->id)->count());

        $pub = Publication::query()->where('title', 'Artikel Pertama Sinta 2')->firstOrFail();
        $this->assertSame(1, $pub->statusHistories()->count());

        // 3. Mahasiswa transitions status drafting -> submitted with OJS proof PDF
        $ojsProof = UploadedFile::fake()->create('bukti-ojs.pdf', 90, 'application/pdf');
        $this->actingAs($this->studentUser)->post(route('publications.status', $pub), [
            'publication_status_id' => $submitted->id,
            'notes' => 'Artikel telah disubmit melalui OJS Jurnal RESTI.',
            'actual_date' => now()->toDateString(),
            'evidence_file' => $ojsProof,
        ])->assertRedirect();

        $pub->refresh();
        $this->assertSame($submitted->id, $pub->publication_status_id);
        $this->assertNotNull($pub->submitted_at);
        $this->assertSame(2, $pub->statusHistories()->count());

        // 4. Assigned Lecturer transitions status submitted -> accepted
        $this->actingAs($this->assignedLecturerUser)->post(route('publications.status', $pub), [
            'publication_status_id' => $accepted->id,
            'notes' => 'LoA diterima, siap masuk pemeriksaan kesiapan rekognisi.',
            'actual_date' => now()->toDateString(),
        ])->assertRedirect();

        $pub->refresh();
        $this->assertNotNull($pub->accepted_at);
        $this->assertSame(3, $pub->statusHistories()->count());

        // 5. Anti-IDOR checks: other student & unassigned lecturer get 403
        $doc = DocumentVersion::query()->where('documentable_id', $pub->id)->latest('id')->firstOrFail();
        Storage::disk('gaspol_private')->assertExists($doc->stored_path);

        $this->actingAs($this->assignedLecturerUser)
            ->get(route('documents.download', $doc))
            ->assertOk();

        $this->actingAs($this->otherStudentUser)
            ->post(route('publications.status', $pub), [
                'publication_status_id' => $drafting->id,
                'notes' => 'Percobaan ilegal',
            ])
            ->assertForbidden();

        $this->actingAs($this->otherStudentUser)
            ->get(route('documents.download', $doc))
            ->assertForbidden();

        $this->actingAs($this->otherLecturerUser)
            ->post(route('publications.status', $pub), [
                'publication_status_id' => $drafting->id,
                'notes' => 'Percobaan dosen lain',
            ])
            ->assertForbidden();

        $this->actingAs($this->otherLecturerUser)
            ->get(route('documents.download', $doc))
            ->assertForbidden();
    }
}
