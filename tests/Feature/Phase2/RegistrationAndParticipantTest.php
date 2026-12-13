<?php

namespace Tests\Feature\Phase2;

use App\Enums\ParticipantStatus;
use App\Enums\PeriodStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\DocumentVersion;
use App\Models\GaspolPeriod;
use App\Models\Participant;
use App\Models\Registration;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrationAndParticipantTest extends TestCase
{
    use RefreshDatabase;

    private User $adminProdi;

    private User $kaprodi;

    private User $studentUserA;

    private User $studentUserB;

    private GaspolPeriod $openPeriod;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('gaspol_private');
        $this->seed(RoleAndPermissionSeeder::class);

        $this->adminProdi = User::factory()->create(['is_active' => true]);
        $this->adminProdi->assignRole(UserRole::AdminProdi->value);

        $this->kaprodi = User::factory()->create(['is_active' => true]);
        $this->kaprodi->assignRole(UserRole::Kaprodi->value);

        $this->studentUserA = User::factory()->create(['is_active' => true]);
        $this->studentUserA->assignRole(UserRole::Mahasiswa->value);

        $this->studentUserB = User::factory()->create(['is_active' => true]);
        $this->studentUserB->assignRole(UserRole::Mahasiswa->value);

        Student::query()->create([
            'user_id' => $this->studentUserA->id,
            'nim' => '2205040101',
            'program_studi' => 'Teknik Informatika S1',
            'angkatan' => 2022,
            'semester' => 7,
            'kelas' => 'TI-7A',
            'gpa' => 3.75,
        ]);

        Student::query()->create([
            'user_id' => $this->studentUserB->id,
            'nim' => '2205040102',
            'program_studi' => 'Teknik Informatika S1',
            'angkatan' => 2022,
            'semester' => 3,
            'kelas' => 'TI-3A',
            'gpa' => 2.80,
        ]);

        $this->openPeriod = GaspolPeriod::query()->create([
            'code' => 'GASPOL-TEST-1',
            'name' => 'GASPOL Test Batch 1',
            'academic_year' => '2026/2027',
            'semester_type' => 'ganjil',
            'registration_open_at' => now()->subDay(),
            'registration_close_at' => now()->addDays(14),
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(4)->toDateString(),
            'quota' => 20,
            'min_semester' => 5,
            'min_gpa' => 3.00,
            'status' => PeriodStatus::Open,
            'is_archived' => false,
            'created_by' => $this->adminProdi->id,
        ]);
    }

    public function test_full_internal_registration_review_approval_and_private_document_flow(): void
    {
        // 1. Mahasiswa A submits registration with private PDF document
        $pdfV1 = UploadedFile::fake()->create('proposal-awal.pdf', 120, 'application/pdf');

        $this->actingAs($this->studentUserA)->post(route('registrations.store'), [
            'period_id' => $this->openPeriod->id,
            'research_topic' => 'Deteksi Anomali Jaringan Berbasis Deep Learning',
            'publication_plan' => 'Menyusun artikel untuk jurnal Sinta 2 dalam 4 bulan.',
            'target_venue' => 'Jurnal RESTI (Sinta 2)',
            'document' => $pdfV1,
        ])->assertRedirect();

        $registration = Registration::query()->firstOrFail();
        $this->assertSame(RegistrationStatus::Submitted, $registration->status);

        $docV1 = DocumentVersion::query()->where('documentable_id', $registration->id)->firstOrFail();
        $this->assertSame(1, $docV1->version_number);
        Storage::disk('gaspol_private')->assertExists($docV1->stored_path);

        // 2. Duplicate registration in same period is blocked
        $this->actingAs($this->studentUserA)->post(route('registrations.store'), [
            'period_id' => $this->openPeriod->id,
            'research_topic' => 'Duplikat',
            'publication_plan' => 'Duplikat',
        ])->assertSessionHasErrors('period_id');

        // 3. Admin Prodi requests revision
        $this->actingAs($this->adminProdi)->patch(route('registrations.review', $registration), [
            'status' => RegistrationStatus::RevisionNeeded->value,
            'admin_notes' => 'Mohon lengkapi daftar pustaka awal.',
        ])->assertRedirect();

        $registration->refresh();
        $this->assertSame(RegistrationStatus::RevisionNeeded, $registration->status);

        // 4. Mahasiswa A revises and uploads v2 document
        $pdfV2 = UploadedFile::fake()->create('proposal-revisi.pdf', 150, 'application/pdf');
        $this->actingAs($this->studentUserA)->post(route('registrations.update', $registration), [
            'research_topic' => 'Deteksi Anomali Jaringan Berbasis Transformer',
            'publication_plan' => 'Revisi lengkap dengan referensi 20 artikel terbaru.',
            'target_venue' => 'Jurnal RESTI (Sinta 2)',
            'document' => $pdfV2,
        ])->assertRedirect();

        $docV1->refresh();
        $this->assertFalse($docV1->is_latest);
        $docV2 = DocumentVersion::query()->where('version_number', 2)->firstOrFail();
        $this->assertTrue($docV2->is_latest);

        // 5. Kaprodi approves registration -> auto-creates Participant
        $this->actingAs($this->kaprodi)->patch(route('registrations.decide', $registration), [
            'decision' => RegistrationStatus::Accepted->value,
            'notes' => 'Disetujui untuk mengikuti pendampingan GASPOL.',
        ])->assertRedirect();

        $registration->refresh();
        $this->assertSame(RegistrationStatus::Accepted, $registration->status);

        $participant = Participant::query()->where('registration_id', $registration->id)->firstOrFail();
        $this->assertSame(ParticipantStatus::Active, $participant->status);

        $docV2->refresh();
        $this->assertSame($participant->id, $docV2->participant_id);

        // 6. Authorized download works for owner & Kaprodi with nosniff header
        $this->actingAs($this->studentUserA)
            ->get(route('documents.download', $docV2))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($this->kaprodi)
            ->get(route('documents.download', $docV2))
            ->assertOk();

        // 7. Anti-IDOR: Mahasiswa B cannot download Mahasiswa A's document or view participant detail
        $this->actingAs($this->studentUserB)
            ->get(route('documents.download', $docV2))
            ->assertForbidden();

        $this->actingAs($this->studentUserB)
            ->get(route('participants.show', $participant))
            ->assertForbidden();

        // 8. Least privilege: Pimpinan Fakultas can view participant summary, cannot download private docs or mutate status
        $facultyLeader = User::factory()->create(['is_active' => true]);
        $facultyLeader->assignRole(UserRole::PimpinanFakultas->value);

        $this->actingAs($facultyLeader)
            ->get(route('participants.show', $participant))
            ->assertOk();

        $this->actingAs($facultyLeader)
            ->get(route('documents.download', $docV2))
            ->assertForbidden();

        $this->actingAs($facultyLeader)
            ->patch(route('participants.status', $participant), ['status' => ParticipantStatus::Completed->value])
            ->assertForbidden();
    }

    public function test_registration_enforces_open_period_and_prerequisites(): void
    {
        // Mahasiswa B has semester 3 (< 5) and GPA 2.80 (< 3.00) -> blocked
        $this->actingAs($this->studentUserB)->post(route('registrations.store'), [
            'period_id' => $this->openPeriod->id,
            'research_topic' => 'Topik Uji Prasyarat',
            'publication_plan' => 'Rencana uji prasyarat.',
        ])->assertSessionHasErrors('period_id');

        // Closed period -> blocked even for eligible Mahasiswa A
        $closedPeriod = GaspolPeriod::query()->create([
            'code' => 'GASPOL-CLOSED',
            'name' => 'Periode Tertutup',
            'academic_year' => '2025/2026',
            'semester_type' => 'genap',
            'registration_open_at' => now()->subMonths(3),
            'registration_close_at' => now()->subMonths(2),
            'start_date' => now()->subMonths(2)->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'status' => PeriodStatus::Closed,
            'is_archived' => false,
        ]);

        $this->actingAs($this->studentUserA)->post(route('registrations.store'), [
            'period_id' => $closedPeriod->id,
            'research_topic' => 'Topik Periode Tutup',
            'publication_plan' => 'Rencana periode tutup.',
        ])->assertSessionHasErrors('period_id');
    }
}
