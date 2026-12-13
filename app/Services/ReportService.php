<?php

namespace App\Services;

use App\Enums\ParticipantStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\GaspolPeriod;
use App\Models\Participant;
use App\Models\Publication;
use App\Models\Registration;
use App\Models\User;

class ReportService
{
    /**
     * @return list<array{key: string, title: string, description: string}>
     */
    public function catalog(): array
    {
        return [
            ['key' => 'registrations', 'title' => '1. Daftar Pendaftar per Periode', 'description' => 'Rekap seluruh pendaftaran internal mahasiswa beserta status kelengkapan.'],
            ['key' => 'selection_results', 'title' => '2. Daftar Peserta Diterima & Tidak Diterima', 'description' => 'Hasil penetapan seleksi internal oleh Kaprodi / Admin berwenang.'],
            ['key' => 'by_supervisor', 'title' => '3. Daftar Peserta Berdasarkan Dosen Pembimbing', 'description' => 'Distribusi mahasiswa bimbingan aktif per dosen pembimbing internal.'],
            ['key' => 'supervision_summary', 'title' => '4. Rekap Jumlah & Frekuensi Bimbingan', 'description' => 'Rekapitulasi jumlah sesi konsultasi dan logbook bimbingan per peserta.'],
            ['key' => 'publication_progress', 'title' => '5. Rekap Progres Publikasi Berdasarkan Status', 'description' => 'Daftar karya ilmiah peserta, target jurnal, klaim indeksasi, kemiripan, dan status terkini.'],
            ['key' => 'at_risk_participants', 'title' => '6. Daftar Mahasiswa Belum Aktif / Tertinggal', 'description' => 'Peserta aktif yang belum memperbarui progres bimbingan/publikasi > 14 hari.'],
            ['key' => 'ready_for_recognition', 'title' => '7. Daftar Peserta Siap Mengajukan Rekognisi (Internal)', 'description' => 'Peserta yang dinyatakan siap secara internal untuk melanjutkan ke MBKM UNIMMA.'],
            ['key' => 'mbkm_reported', 'title' => '8. Rekap Peserta Melaporkan Pengajuan di MBKM', 'description' => 'Monitoring internal peserta yang telah melaporkan pengajuan melalui portal MBKM UNIMMA.'],
            ['key' => 'period_recap', 'title' => '9. Rekap Hasil Program per Periode', 'description' => 'Ringkasan komparatif jumlah pendaftar, peserta, siap rekognisi, dan lapor MBKM antar periode.'],
            ['key' => 'graduation_contribution', 'title' => '10. Kontribusi Peserta terhadap Kelulusan Tepat Waktu', 'description' => 'Evaluasi kontribusi peserta GASPOL terhadap kelulusan tepat waktu (data akademik input terbatas Admin).'],
        ];
    }

    /**
     * @param  array{period_id?: ?string, angkatan?: ?string, lecturer_id?: ?string}  $filters
     * @return array{key: string, title: string, headings: list<string>, rows: list<list<string|int>>}
     */
    public function generate(string $reportKey, array $filters, User $user): array
    {
        $isLecturer = $user->hasRole(UserRole::DosenPembimbing->value);
        $periodId = ! empty($filters['period_id']) ? (int) $filters['period_id'] : null;
        $angkatan = ! empty($filters['angkatan']) ? (int) $filters['angkatan'] : null;
        $lecturerId = $isLecturer
            ? $user->lecturer?->id
            : (! empty($filters['lecturer_id']) ? (int) $filters['lecturer_id'] : null);

        return match ($reportKey) {
            'registrations' => $this->reportRegistrations($periodId, $angkatan),
            'selection_results' => $this->reportSelectionResults($periodId, $angkatan),
            'by_supervisor' => $this->reportBySupervisor($periodId, $angkatan, $lecturerId),
            'supervision_summary' => $this->reportSupervisionSummary($periodId, $angkatan, $lecturerId),
            'publication_progress' => $this->reportPublicationProgress($periodId, $angkatan, $lecturerId),
            'at_risk_participants' => $this->reportAtRisk($periodId, $angkatan, $lecturerId),
            'ready_for_recognition' => $this->reportReadyForRecognition($periodId, $angkatan, $lecturerId),
            'mbkm_reported' => $this->reportMbkmReported($periodId, $angkatan, $lecturerId),
            'period_recap' => $this->reportPeriodRecap(),
            'graduation_contribution' => $this->reportGraduationContribution($periodId, $angkatan, $lecturerId),
            default => $this->reportRegistrations($periodId, $angkatan),
        };
    }

    /**
     * @return array{key: string, title: string, headings: list<string>, rows: list<list<string|int>>}
     */
    private function reportRegistrations(?int $periodId, ?int $angkatan): array
    {
        $rows = Registration::query()
            ->with(['period:id,code,name', 'student.user:id,name'])
            ->when($periodId, fn ($q) => $q->where('period_id', $periodId))
            ->when($angkatan, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('angkatan', $angkatan)))
            ->latest('id')
            ->get()
            ->map(static fn (Registration $r): array => [
                $r->registration_code,
                $r->period?->code ?? '—',
                $r->student?->nim ?? '—',
                $r->student?->user?->name ?? '—',
                (int) ($r->student?->angkatan ?? 0),
                $r->research_topic,
                $r->status->label(),
                $r->created_at?->format('Y-m-d') ?? '—',
            ])
            ->all();

        return [
            'key' => 'registrations',
            'title' => 'Daftar Pendaftar GASPOL per Periode',
            'headings' => ['Kode Daftar', 'Periode', 'NIM', 'Nama Mahasiswa', 'Angkatan', 'Topik Penelitian', 'Status', 'Tanggal Daftar'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{key: string, title: string, headings: list<string>, rows: list<list<string|int>>}
     */
    private function reportSelectionResults(?int $periodId, ?int $angkatan): array
    {
        $rows = Registration::query()
            ->with(['period:id,code', 'student.user:id,name', 'approver:id,name'])
            ->whereIn('status', [RegistrationStatus::Accepted, RegistrationStatus::Rejected])
            ->when($periodId, fn ($q) => $q->where('period_id', $periodId))
            ->when($angkatan, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('angkatan', $angkatan)))
            ->latest('approved_at')
            ->get()
            ->map(static fn (Registration $r): array => [
                $r->registration_code,
                $r->period?->code ?? '—',
                $r->student?->nim ?? '—',
                $r->student?->user?->name ?? '—',
                $r->status->label(),
                $r->approver?->name ?? '—',
                $r->approved_at?->format('Y-m-d') ?? '—',
                $r->admin_notes ?? '—',
            ])
            ->all();

        return [
            'key' => 'selection_results',
            'title' => 'Daftar Peserta Diterima dan Tidak Diterima',
            'headings' => ['Kode Daftar', 'Periode', 'NIM', 'Nama Mahasiswa', 'Keputusan', 'Penetap', 'Tanggal', 'Catatan'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{key: string, title: string, headings: list<string>, rows: list<list<string|int>>}
     */
    private function reportBySupervisor(?int $periodId, ?int $angkatan, ?int $lecturerId): array
    {
        $rows = $this->participantBaseQuery($periodId, $angkatan, $lecturerId)
            ->with(['period:id,code', 'student.user:id,name', 'activeSupervisorAssignments.lecturer.user:id,name'])
            ->get()
            ->map(static fn (Participant $p): array => [
                $p->period?->code ?? '—',
                $p->student?->nim ?? '—',
                $p->student?->user?->name ?? '—',
                (int) ($p->student?->angkatan ?? 0),
                $p->activeSupervisorAssignments->map(static fn ($a) => $a->lecturer?->user?->name)->filter()->implode(', ') ?: 'Belum ditetapkan',
                $p->status->label(),
            ])
            ->all();

        return [
            'key' => 'by_supervisor',
            'title' => 'Daftar Peserta Berdasarkan Dosen Pembimbing',
            'headings' => ['Periode', 'NIM', 'Nama Mahasiswa', 'Angkatan', 'Dosen Pembimbing Aktif', 'Status Peserta'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{key: string, title: string, headings: list<string>, rows: list<list<string|int>>}
     */
    private function reportSupervisionSummary(?int $periodId, ?int $angkatan, ?int $lecturerId): array
    {
        $rows = $this->participantBaseQuery($periodId, $angkatan, $lecturerId)
            ->with(['period:id,code', 'student.user:id,name', 'activeSupervisorAssignments.lecturer.user:id,name'])
            ->withCount(['consultations', 'supervisionLogs'])
            ->get()
            ->map(static fn (Participant $p): array => [
                $p->period?->code ?? '—',
                $p->student?->nim ?? '—',
                $p->student?->user?->name ?? '—',
                $p->activeSupervisorAssignments->first()?->lecturer?->user?->name ?? '—',
                (int) $p->consultations_count,
                (int) $p->supervision_logs_count,
                $p->last_progress_at?->format('Y-m-d') ?? 'Belum ada',
            ])
            ->all();

        return [
            'key' => 'supervision_summary',
            'title' => 'Rekap Jumlah dan Frekuensi Bimbingan',
            'headings' => ['Periode', 'NIM', 'Nama Mahasiswa', 'Pembimbing Utama', 'Jumlah Konsultasi', 'Jumlah Logbook', 'Progres Terakhir'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{key: string, title: string, headings: list<string>, rows: list<list<string|int>>}
     */
    private function reportPublicationProgress(?int $periodId, ?int $angkatan, ?int $lecturerId): array
    {
        $participantIds = $this->participantBaseQuery($periodId, $angkatan, $lecturerId)->pluck('id');

        $rows = Publication::query()
            ->with(['participant.student.user:id,name', 'participant.period:id,code', 'status:id,name'])
            ->whereIn('participant_id', $participantIds)
            ->latest('updated_at')
            ->get()
            ->map(static fn (Publication $pub): array => [
                $pub->participant?->period?->code ?? '—',
                $pub->participant?->student?->nim ?? '—',
                $pub->participant?->student?->user?->name ?? '—',
                $pub->title,
                $pub->venue_name,
                $pub->claimed_indexation ?? '—',
                $pub->authorship_role->label(),
                $pub->similarity_percentage !== null ? "{$pub->similarity_percentage}%" : '—',
                $pub->status?->name ?? '—',
            ])
            ->all();

        return [
            'key' => 'publication_progress',
            'title' => 'Rekap Progres Publikasi Berdasarkan Status',
            'headings' => ['Periode', 'NIM', 'Nama Mahasiswa', 'Judul Karya', 'Jurnal/Konferensi', 'Klaim Indeksasi', 'Peran Penulis', 'Kemiripan', 'Status Publikasi'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{key: string, title: string, headings: list<string>, rows: list<list<string|int>>}
     */
    private function reportAtRisk(?int $periodId, ?int $angkatan, ?int $lecturerId): array
    {
        $rows = $this->participantBaseQuery($periodId, $angkatan, $lecturerId)
            ->with(['period:id,code', 'student.user:id,name', 'activeSupervisorAssignments.lecturer.user:id,name'])
            ->whereNotIn('status', [ParticipantStatus::Completed, ParticipantStatus::Withdrawn])
            ->where(fn ($q) => $q->whereNull('last_progress_at')->orWhere('last_progress_at', '<', now()->subDays(14)))
            ->get()
            ->map(static fn (Participant $p): array => [
                $p->period?->code ?? '—',
                $p->student?->nim ?? '—',
                $p->student?->user?->name ?? '—',
                $p->activeSupervisorAssignments->first()?->lecturer?->user?->name ?? 'Belum ditetapkan',
                $p->status->label(),
                $p->last_progress_at?->format('Y-m-d') ?? 'Belum pernah diperbarui',
            ])
            ->all();

        return [
            'key' => 'at_risk_participants',
            'title' => 'Daftar Mahasiswa Belum Aktif / Tertinggal (>14 Hari)',
            'headings' => ['Periode', 'NIM', 'Nama Mahasiswa', 'Pembimbing', 'Status Peserta', 'Pembaruan Progres Terakhir'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{key: string, title: string, headings: list<string>, rows: list<list<string|int>>}
     */
    private function reportReadyForRecognition(?int $periodId, ?int $angkatan, ?int $lecturerId): array
    {
        $rows = $this->participantBaseQuery($periodId, $angkatan, $lecturerId)
            ->with(['period:id,code', 'student.user:id,name', 'activeSupervisorAssignments.lecturer.user:id,name'])
            ->where('status', ParticipantStatus::ReadyForRecognition)
            ->get()
            ->map(static fn (Participant $p): array => [
                $p->period?->code ?? '—',
                $p->student?->nim ?? '—',
                $p->student?->user?->name ?? '—',
                $p->activeSupervisorAssignments->first()?->lecturer?->user?->name ?? '—',
                $p->status->label(),
                $p->last_progress_at?->format('Y-m-d') ?? '—',
            ])
            ->all();

        return [
            'key' => 'ready_for_recognition',
            'title' => 'Daftar Peserta Siap Mengajukan Rekognisi (Internal Prodi)',
            'headings' => ['Periode', 'NIM', 'Nama Mahasiswa', 'Pembimbing', 'Status Internal', 'Tanggal Evaluasi'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{key: string, title: string, headings: list<string>, rows: list<list<string|int>>}
     */
    private function reportMbkmReported(?int $periodId, ?int $angkatan, ?int $lecturerId): array
    {
        $rows = $this->participantBaseQuery($periodId, $angkatan, $lecturerId)
            ->with(['period:id,code', 'student.user:id,name'])
            ->whereNotNull('mbkm_reported_at')
            ->get()
            ->map(static fn (Participant $p): array => [
                $p->period?->code ?? '—',
                $p->student?->nim ?? '—',
                $p->student?->user?->name ?? '—',
                $p->mbkm_reported_at?->format('Y-m-d') ?? '—',
                $p->mbkm_report_note ?? '—',
                $p->status->label(),
            ])
            ->all();

        return [
            'key' => 'mbkm_reported',
            'title' => 'Rekap Peserta Melaporkan Pengajuan melalui MBKM UNIMMA',
            'headings' => ['Periode', 'NIM', 'Nama Mahasiswa', 'Tanggal Lapor', 'Catatan Monitoring Internal', 'Status Peserta'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{key: string, title: string, headings: list<string>, rows: list<list<string|int>>}
     */
    private function reportPeriodRecap(): array
    {
        $rows = GaspolPeriod::query()
            ->withCount([
                'registrations',
                'participants',
                'participants as ready_count' => fn ($q) => $q->where('status', ParticipantStatus::ReadyForRecognition),
                'participants as mbkm_count' => fn ($q) => $q->where('status', ParticipantStatus::MbkmReported),
                'participants as completed_count' => fn ($q) => $q->where('status', ParticipantStatus::Completed),
            ])
            ->orderByDesc('start_date')
            ->get()
            ->map(static fn (GaspolPeriod $p): array => [
                $p->code,
                $p->name,
                $p->academic_year,
                $p->status->label(),
                (int) $p->registrations_count,
                (int) $p->participants_count,
                (int) $p->ready_count,
                (int) $p->mbkm_count,
                (int) $p->completed_count,
            ])
            ->all();

        return [
            'key' => 'period_recap',
            'title' => 'Rekap Hasil Program GASPOL per Periode',
            'headings' => ['Kode', 'Nama Periode', 'Tahun Akademik', 'Status', 'Pendaftar', 'Peserta Diterima', 'Siap Rekognisi', 'Lapor MBKM', 'Selesai'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{key: string, title: string, headings: list<string>, rows: list<list<string|int>>}
     */
    private function reportGraduationContribution(?int $periodId, ?int $angkatan, ?int $lecturerId): array
    {
        $rows = $this->participantBaseQuery($periodId, $angkatan, $lecturerId)
            ->with(['period:id,code', 'student.user:id,name'])
            ->get()
            ->map(static fn (Participant $p): array => [
                $p->period?->code ?? '—',
                $p->student?->nim ?? '—',
                $p->student?->user?->name ?? '—',
                (int) ($p->student?->angkatan ?? 0),
                $p->status->label(),
                $p->student?->graduation_status ?? 'Belum diinput',
                $p->student?->graduated_at?->format('Y-m-d') ?? '—',
                $p->student?->is_on_time_graduation === null
                    ? 'Belum diinput'
                    : ($p->student->is_on_time_graduation ? 'Ya (Tepat Waktu)' : 'Tidak'),
            ])
            ->all();

        return [
            'key' => 'graduation_contribution',
            'title' => 'Laporan Kontribusi Peserta terhadap Kelulusan Tepat Waktu',
            'headings' => ['Periode', 'NIM', 'Nama Mahasiswa', 'Angkatan', 'Status GASPOL', 'Status Kelulusan', 'Tanggal Lulus', 'Tepat Waktu'],
            'rows' => $rows,
        ];
    }

    private function participantBaseQuery(?int $periodId, ?int $angkatan, ?int $lecturerId)
    {
        return Participant::query()
            ->when($periodId, fn ($q) => $q->where('period_id', $periodId))
            ->when($angkatan, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('angkatan', $angkatan)))
            ->when($lecturerId, fn ($q) => $q->whereHas('supervisorAssignments', fn ($a) => $a->where('lecturer_id', $lecturerId)))
            ->latest('enrolled_at');
    }
}
