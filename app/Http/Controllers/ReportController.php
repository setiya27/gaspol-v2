<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Exports\GenericReportExport;
use App\Models\GaspolPeriod;
use App\Models\Lecturer;
use App\Models\Student;
use App\Services\AuditLogService;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $reportKey = (string) $request->query('report_type', 'registrations');
        $filters = $request->only(['period_id', 'angkatan', 'lecturer_id']);

        $report = $this->reportService->generate($reportKey, $filters, $user);

        $canManageGraduation = $user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AdminProdi->value]);
        $studentsForGraduation = $canManageGraduation
            ? Student::query()
                ->with('user:id,name')
                ->whereHas('participants')
                ->orderBy('nim')
                ->limit(100)
                ->get()
                ->map(static fn (Student $s): array => [
                    'id' => $s->id,
                    'nim' => $s->nim,
                    'name' => $s->user?->name ?? '—',
                    'angkatan' => $s->angkatan,
                    'graduation_status' => $s->graduation_status ?? '',
                    'graduated_at' => $s->graduated_at?->format('Y-m-d') ?? '',
                    'is_on_time_graduation' => $s->is_on_time_graduation,
                ])
                ->all()
            : [];

        return Inertia::render('Reports/Index', [
            'catalog' => $this->reportService->catalog(),
            'report' => $report,
            'filters' => [
                'report_type' => $report['key'],
                'period_id' => (string) ($filters['period_id'] ?? ''),
                'angkatan' => (string) ($filters['angkatan'] ?? ''),
                'lecturer_id' => (string) ($filters['lecturer_id'] ?? ''),
            ],
            'filterOptions' => [
                'periods' => GaspolPeriod::query()->orderByDesc('id')->get(['id', 'code', 'name']),
                'angkatans' => Student::query()->select('angkatan')->distinct()->orderByDesc('angkatan')->pluck('angkatan')->values()->all(),
                'lecturers' => Lecturer::query()->with('user:id,name')->get()->map(static fn (Lecturer $l): array => [
                    'id' => $l->id,
                    'name' => $l->user?->name ?? '—',
                ])->all(),
            ],
            'isLecturer' => $user->hasRole(UserRole::DosenPembimbing->value),
            'canManageGraduation' => $canManageGraduation,
            'studentsForGraduation' => $studentsForGraduation,
        ]);
    }

    public function exportPdf(Request $request): HttpResponse
    {
        $reportKey = (string) $request->query('report_type', 'registrations');
        $filters = $request->only(['period_id', 'angkatan', 'lecturer_id']);
        $report = $this->reportService->generate($reportKey, $filters, $request->user());

        $this->auditLogService->record(
            action: 'report.exported_pdf',
            module: 'reports',
            newValues: ['report_type' => $report['key'], 'rows_count' => count($report['rows'])],
            description: "Laporan PDF '{$report['title']}' diekspor oleh {$request->user()->name}.",
            actor: $request->user(),
        );

        $pdf = Pdf::loadView('reports.pdf.generic', [
            'report' => $report,
            'generatedAt' => now()->format('d M Y H:i').' WIB',
            'generatedDate' => now()->format('d M Y'),
            'generatedBy' => $request->user()->name,
        ])->setPaper('a4', 'landscape');

        return $pdf->download("gaspol-laporan-{$report['key']}-".now()->format('Ymd').'.pdf');
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $reportKey = (string) $request->query('report_type', 'registrations');
        $filters = $request->only(['period_id', 'angkatan', 'lecturer_id']);
        $report = $this->reportService->generate($reportKey, $filters, $request->user());

        $this->auditLogService->record(
            action: 'report.exported_excel',
            module: 'reports',
            newValues: ['report_type' => $report['key'], 'rows_count' => count($report['rows'])],
            description: "Laporan Excel '{$report['title']}' diekspor oleh {$request->user()->name}.",
            actor: $request->user(),
        );

        return Excel::download(
            new GenericReportExport($report['title'], $report['headings'], $report['rows']),
            "gaspol-laporan-{$report['key']}-".now()->format('Ymd').'.xlsx',
        );
    }

    public function updateGraduation(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'graduation_status' => ['required', 'string', 'max:30'],
            'graduated_at' => ['nullable', 'date'],
            'is_on_time_graduation' => ['required', 'boolean'],
        ]);

        $student->update($validated);

        $this->auditLogService->record(
            action: 'student.graduation_updated',
            module: 'reports',
            auditable: $student,
            newValues: $validated,
            description: "Data kelulusan mahasiswa {$student->nim} diperbarui oleh {$request->user()->name} untuk evaluasi laporan.",
            actor: $request->user(),
        );

        return back()->with('success', "Data kelulusan mahasiswa NIM {$student->nim} berhasil disimpan.");
    }
}
