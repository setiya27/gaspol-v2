<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\Supervision\StoreLecturerRequest;
use App\Http\Requests\Supervision\UpdateLecturerRequest;
use App\Models\Lecturer;
use App\Models\User;
use App\Services\LecturerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LecturerController extends Controller
{
    public function __construct(
        private readonly LecturerService $lecturerService,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $lecturers = Lecturer::query()
            ->with('user:id,name,email,phone,is_active')
            ->withCount(['activeSupervisorAssignments', 'supervisionLogs'])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('nidn', 'like', "%{$search}%")
                        ->orWhere('expertise', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($u) use ($search): void {
                            $u->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('is_active')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString()
            ->through(static fn (Lecturer $lecturer): array => [
                'id' => $lecturer->id,
                'user_id' => $lecturer->user_id,
                'name' => $lecturer->user?->name ?? '—',
                'email' => $lecturer->user?->email ?? '—',
                'nidn' => $lecturer->nidn,
                'nip' => $lecturer->nip,
                'academic_title' => $lecturer->academic_title,
                'expertise' => $lecturer->expertise,
                'max_supervisees' => $lecturer->max_supervisees,
                'active_supervisees_count' => $lecturer->active_supervisor_assignments_count,
                'supervision_logs_count' => $lecturer->supervision_logs_count,
                'phone' => $lecturer->phone ?? $lecturer->user?->phone,
                'is_active' => $lecturer->is_active,
            ]);

        $unlinkedLecturerUsers = User::query()
            ->role(UserRole::DosenPembimbing->value)
            ->doesntHave('lecturer')
            ->get(['id', 'name', 'email']);

        return Inertia::render('Lecturers/Index', [
            'lecturers' => $lecturers,
            'unlinkedUsers' => $unlinkedLecturerUsers,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'summary' => [
                'total' => Lecturer::query()->count(),
                'active' => Lecturer::query()->where('is_active', true)->count(),
                'total_capacity' => (int) Lecturer::query()->where('is_active', true)->sum('max_supervisees'),
            ],
        ]);
    }

    public function store(StoreLecturerRequest $request): RedirectResponse
    {
        $this->lecturerService->create($request->validated(), $request->user());

        return back()->with('success', 'Data dosen pembimbing berhasil ditambahkan.');
    }

    public function update(UpdateLecturerRequest $request, Lecturer $lecturer): RedirectResponse
    {
        $this->lecturerService->update($lecturer, $request->validated(), $request->user());

        return back()->with('success', 'Data dosen pembimbing berhasil diperbarui.');
    }
}
