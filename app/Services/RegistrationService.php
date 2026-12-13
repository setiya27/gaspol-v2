<?php

namespace App\Services;

use App\Enums\ParticipantStatus;
use App\Enums\RegistrationStatus;
use App\Models\GaspolPeriod;
use App\Models\Participant;
use App\Models\Registration;
use App\Models\Student;
use App\Models\User;
use App\Notifications\GaspolActivityNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RegistrationService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly DocumentStorageService $documentStorageService,
    ) {}

    /**
     * @param  array{period_id: int, research_topic: string, publication_plan: string, target_venue?: ?string}  $data
     */
    public function submit(Student $student, array $data, ?UploadedFile $document, User $actor): Registration
    {
        $period = GaspolPeriod::query()->findOrFail($data['period_id']);

        if (! $period->isAcceptingRegistrations()) {
            throw ValidationException::withMessages([
                'period_id' => 'Periode GASPOL yang dipilih sedang tidak membuka pendaftaran internal.',
            ]);
        }

        if (Registration::query()->where('period_id', $period->id)->where('student_id', $student->id)->exists()) {
            throw ValidationException::withMessages([
                'period_id' => 'Anda sudah terdaftar pada periode GASPOL ini.',
            ]);
        }

        if ($period->min_semester !== null && $student->semester < $period->min_semester) {
            throw ValidationException::withMessages([
                'period_id' => "Prasyarat periode ini minimal semester {$period->min_semester} (semester Anda saat ini: {$student->semester}).",
            ]);
        }

        if ($period->min_gpa !== null && ($student->gpa === null || (float) $student->gpa < (float) $period->min_gpa)) {
            throw ValidationException::withMessages([
                'period_id' => "Prasyarat periode ini minimal IPK {$period->min_gpa}. Pastikan IPK pada profil akademik Anda telah diisi dan memenuhi syarat.",
            ]);
        }

        return DB::transaction(function () use ($student, $period, $data, $document, $actor): Registration {
            $registration = Registration::query()->create([
                'period_id' => $period->id,
                'student_id' => $student->id,
                'registration_code' => $this->generateRegistrationCode($period),
                'research_topic' => $data['research_topic'],
                'publication_plan' => $data['publication_plan'],
                'target_venue' => $data['target_venue'] ?? null,
                'status' => RegistrationStatus::Submitted,
            ]);

            if ($document) {
                $this->documentStorageService->storeUploadedFile(
                    file: $document,
                    documentable: $registration,
                    category: 'registration_doc',
                    title: 'Dokumen Awal Pendaftaran GASPOL',
                    uploader: $actor,
                    periodId: $period->id,
                );
            }

            $this->auditLogService->record(
                action: 'registration.submitted',
                module: 'registrations',
                auditable: $registration,
                newValues: [
                    'registration_code' => $registration->registration_code,
                    'period_id' => $period->id,
                    'student_id' => $student->id,
                    'research_topic' => $registration->research_topic,
                    'status' => $registration->status->value,
                ],
                description: "Mahasiswa {$actor->name} ({$student->nim}) mengirim pendaftaran GASPOL {$registration->registration_code}.",
                actor: $actor,
            );

            $actor->notify(new GaspolActivityNotification(
                title: 'Pendaftaran Internal Diterima Sistem',
                message: "Pendaftaran {$registration->registration_code} untuk {$period->name} telah diterima sistem dan menunggu pemeriksaan Admin Prodi.",
                category: 'registration',
                actionUrl: route('registrations.index'),
            ));

            return $registration;
        });
    }

    /**
     * @param  array{research_topic: string, publication_plan: string, target_venue?: ?string}  $data
     */
    public function revise(Registration $registration, array $data, ?UploadedFile $document, User $actor): Registration
    {
        return DB::transaction(function () use ($registration, $data, $document, $actor): Registration {
            $oldStatus = $registration->status->value;

            $registration->update([
                'research_topic' => $data['research_topic'],
                'publication_plan' => $data['publication_plan'],
                'target_venue' => $data['target_venue'] ?? null,
                'status' => RegistrationStatus::Submitted,
            ]);

            if ($document) {
                $this->documentStorageService->storeUploadedFile(
                    file: $document,
                    documentable: $registration,
                    category: 'registration_doc',
                    title: 'Revisi Dokumen Pendaftaran GASPOL',
                    uploader: $actor,
                    periodId: $registration->period_id,
                );
            }

            $this->auditLogService->record(
                action: 'registration.revised',
                module: 'registrations',
                auditable: $registration,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'research_topic' => $registration->research_topic,
                    'status' => RegistrationStatus::Submitted->value,
                ],
                description: "Pendaftaran {$registration->registration_code} diperbarui oleh {$actor->name}.",
                actor: $actor,
            );

            return $registration->fresh();
        });
    }

    /**
     * @param  array{status: string, admin_notes?: ?string}  $data
     */
    public function review(Registration $registration, array $data, User $actor): Registration
    {
        return DB::transaction(function () use ($registration, $data, $actor): Registration {
            $oldStatus = $registration->status->value;
            $newStatus = RegistrationStatus::from($data['status']);

            $registration->update([
                'status' => $newStatus,
                'admin_notes' => $data['admin_notes'] ?? $registration->admin_notes,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ]);

            $this->auditLogService->record(
                action: 'registration.reviewed',
                module: 'registrations',
                auditable: $registration,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => $newStatus->value,
                    'admin_notes' => $registration->admin_notes,
                ],
                description: "Pendaftaran {$registration->registration_code} diperiksa oleh {$actor->name} dengan status {$newStatus->label()}.",
                actor: $actor,
            );

            $registration->student?->user?->notify(new GaspolActivityNotification(
                title: "Status Pendaftaran: {$newStatus->label()}",
                message: "Pendaftaran {$registration->registration_code} diperiksa dengan status {$newStatus->label()}."
                    .($registration->admin_notes ? " Catatan: {$registration->admin_notes}" : ''),
                category: 'registration',
                actionUrl: route('registrations.index'),
            ));

            return $registration->fresh();
        });
    }

    public function decide(Registration $registration, string $decision, ?string $notes, User $actor): Registration
    {
        $targetStatus = RegistrationStatus::from($decision);

        if (! in_array($targetStatus, [RegistrationStatus::Accepted, RegistrationStatus::Rejected], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Keputusan penetapan harus Diterima atau Tidak Diterima.',
            ]);
        }

        if ($targetStatus === RegistrationStatus::Accepted) {
            $period = $registration->period;
            if ($period->quota !== null && $period->participants()->count() >= $period->quota) {
                throw ValidationException::withMessages([
                    'decision' => "Kuota peserta untuk periode {$period->name} ({$period->quota} peserta) sudah terpenuhi.",
                ]);
            }
        }

        return DB::transaction(function () use ($registration, $targetStatus, $notes, $actor): Registration {
            $oldStatus = $registration->status->value;

            $registration->update([
                'status' => $targetStatus,
                'admin_notes' => $notes ?? $registration->admin_notes,
                'approved_by' => $actor->id,
                'approved_at' => now(),
            ]);

            if ($targetStatus === RegistrationStatus::Accepted) {
                $participant = Participant::query()->firstOrCreate(
                    ['registration_id' => $registration->id],
                    [
                        'period_id' => $registration->period_id,
                        'student_id' => $registration->student_id,
                        'status' => ParticipantStatus::Active,
                        'enrolled_at' => now(),
                        'last_progress_at' => now(),
                    ],
                );

                $registration->documents()->update(['participant_id' => $participant->id]);

                $this->auditLogService->record(
                    action: 'participant.enrolled',
                    module: 'participants',
                    auditable: $participant,
                    oldValues: ['registration_status' => $oldStatus],
                    newValues: [
                        'registration_status' => RegistrationStatus::Accepted->value,
                        'participant_id' => $participant->id,
                        'participant_status' => $participant->status->value,
                    ],
                    description: "Pendaftaran {$registration->registration_code} ditetapkan DITERIMA oleh {$actor->name}.",
                    actor: $actor,
                );
            } else {
                $this->auditLogService->record(
                    action: 'registration.rejected',
                    module: 'registrations',
                    auditable: $registration,
                    oldValues: ['status' => $oldStatus],
                    newValues: [
                        'status' => RegistrationStatus::Rejected->value,
                        'admin_notes' => $registration->admin_notes,
                    ],
                    description: "Pendaftaran {$registration->registration_code} ditetapkan TIDAK DITERIMA oleh {$actor->name}.",
                    actor: $actor,
                );
            }

            $registration->student?->user?->notify(new GaspolActivityNotification(
                title: "Keputusan Seleksi Internal: {$targetStatus->label()}",
                message: "Pendaftaran {$registration->registration_code} ditetapkan {$targetStatus->label()} oleh {$actor->name}.",
                category: 'registration',
                actionUrl: route('registrations.index'),
            ));

            return $registration->fresh(['participant']);
        });
    }

    public function updateParticipantStatus(Participant $participant, ParticipantStatus $newStatus, ?string $note, User $actor): Participant
    {
        return DB::transaction(function () use ($participant, $newStatus, $note, $actor): Participant {
            $oldStatus = $participant->status->value;

            $payload = [
                'status' => $newStatus,
                'last_progress_at' => now(),
            ];

            if ($newStatus === ParticipantStatus::Completed) {
                $payload['completed_at'] = now();
            }

            if ($note !== null && $newStatus === ParticipantStatus::MbkmReported) {
                $payload['mbkm_reported_at'] = now();
                $payload['mbkm_report_note'] = $note;
            }

            $participant->update($payload);

            $this->auditLogService->record(
                action: 'participant.status_updated',
                module: 'participants',
                auditable: $participant,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => $newStatus->value,
                    'note' => $note,
                ],
                description: "Status peserta #{$participant->id} diubah dari {$oldStatus} menjadi {$newStatus->value} oleh {$actor->name}.",
                actor: $actor,
            );

            return $participant->fresh();
        });
    }

    private function generateRegistrationCode(GaspolPeriod $period): string
    {
        $prefix = 'REG-'.preg_replace('/[^A-Z0-9]/', '', strtoupper($period->code));
        $prefix = Str::limit($prefix, 24, '');

        do {
            $candidate = $prefix.'-'.strtoupper(Str::random(5));
        } while (Registration::query()->where('registration_code', $candidate)->exists());

        return $candidate;
    }
}
