<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReadinessTemplate;
use App\Models\ReadinessTemplateItem;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ReadinessTemplateController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(): Response
    {
        $templates = ReadinessTemplate::query()
            ->with('items')
            ->withCount('checklists')
            ->orderByDesc('is_active')
            ->latest('id')
            ->get()
            ->map(static fn (ReadinessTemplate $tpl): array => [
                'id' => $tpl->id,
                'code' => $tpl->code,
                'name' => $tpl->name,
                'policy_reference' => $tpl->policy_reference,
                'version' => $tpl->version,
                'category' => $tpl->category,
                'description' => $tpl->description,
                'is_active' => $tpl->is_active,
                'checklists_count' => $tpl->checklists_count,
                'items' => $tpl->items->map(static fn (ReadinessTemplateItem $it): array => [
                    'id' => $it->id,
                    'code' => $it->code,
                    'label' => $it->label,
                    'description' => $it->description,
                    'is_required' => $it->is_required,
                    'sort_order' => $it->sort_order,
                ])->values()->all(),
            ])
            ->all();

        return Inertia::render('Admin/ReadinessTemplates/Index', [
            'templates' => $templates,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:readiness_templates,code'],
            'name' => ['required', 'string', 'max:150'],
            'policy_reference' => ['required', 'string', 'max:80'],
            'version' => ['required', 'string', 'max:20'],
            'category' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:1500'],
            'is_active' => ['required', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.code' => ['required', 'string', 'max:30'],
            'items.*.label' => ['required', 'string', 'max:191'],
            'items.*.description' => ['nullable', 'string', 'max:1000'],
            'items.*.is_required' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $template = ReadinessTemplate::query()->create([
                'code' => strtoupper(trim($validated['code'])),
                'name' => $validated['name'],
                'policy_reference' => $validated['policy_reference'],
                'version' => $validated['version'],
                'category' => $validated['category'],
                'description' => $validated['description'] ?? null,
                'is_active' => $validated['is_active'],
                'created_by' => $request->user()->id,
            ]);

            foreach (array_values($validated['items']) as $idx => $item) {
                ReadinessTemplateItem::query()->create([
                    'template_id' => $template->id,
                    'code' => strtoupper(trim($item['code'])),
                    'label' => $item['label'],
                    'description' => $item['description'] ?? null,
                    'is_required' => (bool) $item['is_required'],
                    'sort_order' => $idx + 1,
                ]);
            }

            $this->auditLogService->record(
                action: 'readiness_template.created',
                module: 'readiness',
                auditable: $template,
                newValues: ['code' => $template->code, 'version' => $template->version],
                description: "Template checklist kesiapan '{$template->name}' (v{$template->version}) dibuat.",
                actor: $request->user(),
            );
        });

        return back()->with('success', 'Template checklist kesiapan versi baru berhasil dibuat.');
    }

    public function toggleActive(Request $request, ReadinessTemplate $readinessTemplate): RedirectResponse
    {
        $readinessTemplate->update(['is_active' => ! $readinessTemplate->is_active]);

        $this->auditLogService->record(
            action: 'readiness_template.toggled',
            module: 'readiness',
            auditable: $readinessTemplate,
            newValues: ['is_active' => $readinessTemplate->is_active],
            description: "Status aktif template checklist {$readinessTemplate->code} diubah.",
            actor: $request->user(),
        );

        return back()->with('success', 'Status aktif template checklist berhasil diperbarui.');
    }
}
