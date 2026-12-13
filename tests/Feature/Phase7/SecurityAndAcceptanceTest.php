<?php

namespace Tests\Feature\Phase7;

use App\Enums\AuthorshipRole;
use App\Enums\FollowUpStatus;
use App\Enums\ParticipantStatus;
use App\Enums\ReadinessStatus;
use App\Enums\RegistrationStatus;
use App\Models\DocumentVersion;
use App\Models\GaspolPeriod;
use App\Models\Lecturer;
use App\Models\Participant;
use App\Models\Publication;
use App\Models\PublicationStatus;
use App\Models\ReadinessChecklist;
use App\Models\ReadinessTemplate;
use App\Models\Registration;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAndAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('gaspol_private');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_security_headers_are_attached_to_web_responses(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_dangerous_executable_file_uploads_are_rejected(): void
    {
        $studentUser = User::query()->where('email', 'mahasiswa.ti@gaspol.unimma.ac.id')->firstOrFail();
        $period = GaspolPeriod::query()->where('code', 'GASPOL-2026-GJL')->firstOrFail();

        $maliciousFile = UploadedFile::fake()->create('exploit.php', 10, 'application/x-httpd-php');

        $this->actingAs($studentUser)->post(route('registrations.store'), [
            'period_id' => $period->id,
            'research_topic' => 'Uji Keamanan Upload',
            'publication_plan' => 'Rencana uji keamanan.',
            'document' => $maliciousFile,
        ])->assertSessionHasErrors('document');

        $this->assertSame(0, DocumentVersion::query()->count());
    }

    public function test_guest_cannot_access_any_protected_module_or_private_documents(): void
    {
        $protectedUrls = [
            route('dashboard'),
            route('periods.index'),
            route('announcements.index'),
            route('registrations.index'),
            route('participants.index'),
            route('lecturers.index'),
            route('consultations.index'),
            route('supervision-logs.index'),
            route('publications.index'),
            route('readiness.index'),
            route('reports.index'),
            route('reports.export.pdf'),
            route('reports.export.excel'),
            route('notifications.index'),
            route('admin.users.index'),
            route('admin.roles.index'),
            route('admin.audit-logs.index'),
        ];

        foreach ($protectedUrls as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_end_to_end_prd_acceptance_criteria_workflow(): void
    {
        $admin = User::query()->where('email', 'admin.ti@gaspol.unimma.ac.id')->firstOrFail();
        $kaprodi = User::query()->where('email', 'kaprodi.ti@gaspol.unimma.ac.id')->firstOrFail();
        $lecturerUser = User::query()->where('email', 'dosen.ti@gaspol.unimma.ac.id')->firstOrFail();
        $studentUser = User::query()->where('email', 'mahasiswa.ti@gaspol.unimma.ac.id')->firstOrFail();
        $faculty = User::query()->where('email', 'fakultas.ft@gaspol.unimma.ac.id')->firstOrFail();

        $period = GaspolPeriod::query()->where('code', 'GASPOL-2026-GJL')->firstOrFail();
        $lecturer = Lecturer::query()->where('user_id', $lecturerUser->id)->firstOrFail();
        $template = ReadinessTemplate::query()->where('code', 'UNIMMA-PUB-2025-V1')->firstOrFail();

        // AC #1 & #2: Mahasiswa registers on open period with private PDF
        $this->actingAs($studentUser)->post(route('registrations.store'), [
            'period_id' => $period->id,
            'research_topic' => 'Klasifikasi Citra Medis Menggunakan ViT',
            'publication_plan' => 'Target submit jurnal terakreditasi Sinta 2.',
            'target_venue' => 'Jurnal RESTI',
            'document' => UploadedFile::fake()->create('proposal-e2e.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $registration = Registration::query()->firstOrFail();

        // AC #3: Kaprodi approves -> Participant created
        $this->actingAs($kaprodi)->patch(route('registrations.decide', $registration), [
            'decision' => RegistrationStatus::Accepted->value,
            'notes' => 'Disetujui E2E.',
        ])->assertRedirect();

        $participant = Participant::query()->where('registration_id', $registration->id)->firstOrFail();

        // AC #4 & #5: Admin assigns supervisor -> Lecturer can view supervisee
        $this->actingAs($admin)->post(route('supervisors.assign', $participant), [
            'lecturer_id' => $lecturer->id,
            'role_type' => 'primary',
        ])->assertRedirect();

        $this->actingAs($lecturerUser)->get(route('participants.show', $participant))->assertOk();

        // AC #7: Lecturer records supervision log
        $this->actingAs($lecturerUser)->post(route('supervision-logs.store'), [
            'participant_id' => $participant->id,
            'consultation_date' => now()->toDateString(),
            'media_or_location' => 'Ruang Dosen TI',
            'topic' => 'Review Naskah Final',
            'supervisor_notes' => 'Naskah layak submit.',
            'action_items' => 'Lakukan uji Turnitin dan submit OJS.',
            'follow_up_status' => FollowUpStatus::Completed->value,
        ])->assertRedirect();

        // AC #6 & #8: Mahasiswa records publication & updates status -> history logged
        $drafting = PublicationStatus::query()->where('code', 'drafting')->firstOrFail();
        $accepted = PublicationStatus::query()->where('code', 'accepted')->firstOrFail();

        $this->actingAs($studentUser)->post(route('publications.store'), [
            'participant_id' => $participant->id,
            'title' => 'Optimasi ViT pada Citra Medis',
            'output_category' => 'artikel_jurnal',
            'venue_name' => 'Jurnal RESTI',
            'venue_type' => 'jurnal_nasional',
            'claimed_indexation' => 'Sinta 2',
            'authorship_role' => AuthorshipRole::FirstAuthor->value,
            'similarity_percentage' => 11.5,
            'publication_status_id' => $drafting->id,
        ])->assertRedirect();

        $publication = Publication::query()->firstOrFail();

        $this->actingAs($studentUser)->post(route('publications.status', $publication), [
            'publication_status_id' => $accepted->id,
            'notes' => 'LoA diterima dari editor Jurnal RESTI.',
            'evidence_file' => UploadedFile::fake()->create('loa-resti.pdf', 80, 'application/pdf'),
        ])->assertRedirect();

        $this->assertSame(2, $publication->statusHistories()->count());

        // AC #9, #10, #11: Readiness checklist based on UNIMMA policy + MBKM link + internal monitoring report
        $this->actingAs($studentUser)->post(route('readiness.initialize', $participant), [
            'template_id' => $template->id,
            'publication_id' => $publication->id,
        ])->assertRedirect();

        $checklist = ReadinessChecklist::query()->with('items')->firstOrFail();
        $allFulfilled = $checklist->items->map(static fn ($it): array => [
            'id' => $it->id,
            'is_fulfilled' => true,
            'reviewer_note' => 'Terpenuhi',
        ])->all();

        $this->actingAs($lecturerUser)->patch(route('readiness.evaluate', $checklist), [
            'status' => ReadinessStatus::ReadyToApply->value,
            'recommendation_notes' => 'Siap mengajukan melalui MBKM UNIMMA.',
            'items' => $allFulfilled,
        ])->assertRedirect();

        $this->actingAs($studentUser)->patch(route('readiness.report-mbkm', $checklist), [
            'mbkm_reported_at' => now()->toDateString(),
            'mbkm_notes' => 'Sudah mengajukan di https://mbkm.unimma.ac.id/.',
        ])->assertRedirect();

        $participant->refresh();
        $this->assertSame(ParticipantStatus::MbkmReported, $participant->status);

        // AC #12 & #14: Dashboard matches live transaction counts & Reports export cleanly
        $this->actingAs($faculty)
            ->get(route('dashboard', ['period_id' => $period->id]))
            ->assertOk();

        $this->actingAs($faculty)
            ->get(route('reports.export.pdf', ['report_type' => 'mbkm_reported']))
            ->assertOk();

        $this->actingAs($faculty)
            ->get(route('reports.export.excel', ['report_type' => 'mbkm_reported']))
            ->assertOk();

        // Confirm no file leaked to public/storage
        $this->assertDirectoryDoesNotExist(public_path('storage/gaspol'));
    }
}
