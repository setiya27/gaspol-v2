<?php

namespace App\Http\Controllers;

use App\Enums\PeriodStatus;
use App\Http\Requests\Period\StorePeriodRequest;
use App\Http\Requests\Period\UpdatePeriodRequest;
use App\Models\GaspolPeriod;
use App\Services\PeriodService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PeriodController extends Controller
{
    public function __construct(
        private readonly PeriodService $periodService,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $archived = trim((string) $request->query('archived', 'active'));

        $periods = GaspolPeriod::query()
            ->withCount(['registrations', 'participants'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('academic_year', 'like', "%{$search}%");
                });
            })
            ->when($status !== '' && in_array($status, PeriodStatus::values(), true), fn ($q) => $q->where('status', $status))
            ->when($archived === 'active', fn ($q) => $q->where('is_archived', false))
            ->when($archived === 'archived', fn ($q) => $q->where('is_archived', true))
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(static fn (GaspolPeriod $period): array => [
                'id' => $period->id,
                'code' => $period->code,
                'name' => $period->name,
                'academic_year' => $period->academic_year,
                'semester_type' => $period->semester_type,
                'registration_open_at' => $period->registration_open_at?->format('Y-m-d\TH:i'),
                'registration_close_at' => $period->registration_close_at?->format('Y-m-d\TH:i'),
                'registration_open_label' => $period->registration_open_at?->toIso8601String(),
                'registration_close_label' => $period->registration_close_at?->toIso8601String(),
                'start_date' => $period->start_date?->format('Y-m-d'),
                'end_date' => $period->end_date?->format('Y-m-d'),
                'quota' => $period->quota,
                'min_semester' => $period->min_semester,
                'min_gpa' => $period->min_gpa !== null ? (string) $period->min_gpa : null,
                'status' => $period->status->value,
                'status_label' => $period->status->label(),
                'status_color' => $period->status->badgeColor(),
                'is_archived' => $period->is_archived,
                'is_accepting_registrations' => $period->isAcceptingRegistrations(),
                'description' => $period->description,
                'registrations_count' => $period->registrations_count,
                'participants_count' => $period->participants_count,
            ]);

        return Inertia::render('Periods/Index', [
            'periods' => $periods,
            'statusOptions' => PeriodStatus::options(),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'archived' => $archived,
            ],
            'summary' => [
                'total' => GaspolPeriod::query()->count(),
                'open' => GaspolPeriod::query()->where('status', PeriodStatus::Open)->where('is_archived', false)->count(),
                'ongoing' => GaspolPeriod::query()->where('status', PeriodStatus::Ongoing)->where('is_archived', false)->count(),
                'archived' => GaspolPeriod::query()->where('is_archived', true)->count(),
            ],
        ]);
    }

    public function store(StorePeriodRequest $request): RedirectResponse
    {
        $this->periodService->create($request->validated(), $request->user());

        return back()->with('success', 'Periode GASPOL baru berhasil dibuat.');
    }

    public function update(UpdatePeriodRequest $request, GaspolPeriod $period): RedirectResponse
    {
        $this->periodService->update($period, $request->validated(), $request->user());

        return back()->with('success', 'Data periode GASPOL berhasil diperbarui.');
    }

    public function updateStatus(Request $request, GaspolPeriod $period): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(PeriodStatus::values())],
        ]);

        $this->periodService->changeStatus($period, PeriodStatus::from($validated['status']), $request->user());

        return back()->with('success', 'Status periode GASPOL berhasil diperbarui.');
    }

    public function toggleArchive(Request $request, GaspolPeriod $period): RedirectResponse
    {
        $updated = $this->periodService->toggleArchive($period, $request->user());

        $message = $updated->is_archived
            ? "Periode {$updated->name} berhasil diarsipkan."
            : "Periode {$updated->name} berhasil dipulihkan dari arsip.";

        return back()->with('success', $message);
    }
}
