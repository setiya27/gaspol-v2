<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PublicationStatus;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PublicationStatusController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(): Response
    {
        $statuses = PublicationStatus::query()
            ->withCount('publications')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (PublicationStatus $status): array => [
                'id' => $status->id,
                'code' => $status->code,
                'name' => $status->name,
                'sort_order' => $status->sort_order,
                'color_badge' => $status->color_badge,
                'is_terminal' => $status->is_terminal,
                'is_active' => $status->is_active,
                'publications_count' => $status->publications_count,
            ])
            ->all();

        return Inertia::render('Admin/PublicationStatuses/Index', [
            'statuses' => $statuses,
            'colorOptions' => ['slate', 'sky', 'indigo', 'violet', 'amber', 'emerald', 'rose'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'alpha_dash', 'unique:publication_statuses,code'],
            'name' => ['required', 'string', 'max:80'],
            'sort_order' => ['required', 'integer', 'min:1', 'max:250'],
            'color_badge' => ['required', 'string', Rule::in(['slate', 'sky', 'indigo', 'violet', 'amber', 'emerald', 'rose'])],
            'is_terminal' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ]);

        $status = PublicationStatus::query()->create([
            ...$validated,
            'code' => strtolower($validated['code']),
        ]);

        $this->auditLogService->record(
            action: 'publication_status.created',
            module: 'publications',
            auditable: $status,
            newValues: $validated,
            description: "Master status publikasi '{$status->name}' ({$status->code}) ditambahkan.",
            actor: $request->user(),
        );

        return back()->with('success', 'Master status publikasi berhasil ditambahkan.');
    }

    public function update(Request $request, PublicationStatus $publicationStatus): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'sort_order' => ['required', 'integer', 'min:1', 'max:250'],
            'color_badge' => ['required', 'string', Rule::in(['slate', 'sky', 'indigo', 'violet', 'amber', 'emerald', 'rose'])],
            'is_terminal' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ]);

        $old = ['name' => $publicationStatus->name, 'is_active' => $publicationStatus->is_active];
        $publicationStatus->update($validated);

        $this->auditLogService->record(
            action: 'publication_status.updated',
            module: 'publications',
            auditable: $publicationStatus,
            oldValues: $old,
            newValues: $validated,
            description: "Master status publikasi '{$publicationStatus->name}' diperbarui.",
            actor: $request->user(),
        );

        return back()->with('success', 'Master status publikasi berhasil diperbarui.');
    }
}
