<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\Announcement\StoreAnnouncementRequest;
use App\Models\Announcement;
use App\Models\GaspolPeriod;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $canManage = $user->can('announcements.manage');
        $userRole = $user->primaryRole()?->value;
        $search = trim((string) $request->query('search', ''));
        $periodId = $request->query('period_id');

        $query = Announcement::query()
            ->with(['period:id,code,name', 'creator:id,name'])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('content', 'like', "%{$search}%");
                });
            })
            ->when($periodId, fn ($q) => $q->where('period_id', $periodId));

        if (! $canManage) {
            $query
                ->where(function ($q): void {
                    $q->whereNull('published_at')->orWhere('published_at', '<=', now());
                })
                ->where(function ($q): void {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
                });
        }

        $announcements = $query
            ->orderByDesc('is_pinned')
            ->latest('published_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(static function (Announcement $item) use ($canManage, $userRole): ?array {
                $targets = $item->target_roles ?? [];
                if (! $canManage && ! empty($targets) && $userRole && ! in_array($userRole, $targets, true)) {
                    return null;
                }

                return [
                    'id' => $item->id,
                    'period_id' => $item->period_id,
                    'period_name' => $item->period?->name,
                    'title' => $item->title,
                    'content' => $item->content,
                    'target_roles' => $targets,
                    'is_pinned' => $item->is_pinned,
                    'published_at' => $item->published_at?->toIso8601String(),
                    'published_at_input' => $item->published_at?->format('Y-m-d\TH:i'),
                    'expires_at' => $item->expires_at?->toIso8601String(),
                    'expires_at_input' => $item->expires_at?->format('Y-m-d\TH:i'),
                    'creator_name' => $item->creator?->name ?? 'Admin Prodi',
                ];
            });

        // Filter nulls cleanly if non-manager role had role-targeted items
        $announcements->setCollection(
            $announcements->getCollection()->filter()->values()
        );

        return Inertia::render('Announcements/Index', [
            'announcements' => $announcements,
            'periods' => GaspolPeriod::query()->where('is_archived', false)->orderByDesc('id')->get(['id', 'code', 'name']),
            'roles' => UserRole::options(),
            'filters' => [
                'search' => $search,
                'period_id' => $periodId ? (string) $periodId : '',
            ],
        ]);
    }

    public function store(StoreAnnouncementRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $announcement = Announcement::query()->create([
            ...$validated,
            'published_at' => $validated['published_at'] ?? now(),
            'created_by' => $request->user()->id,
        ]);

        $this->auditLogService->record(
            action: 'announcement.created',
            module: 'announcements',
            auditable: $announcement,
            newValues: ['title' => $announcement->title, 'period_id' => $announcement->period_id],
            description: "Pengumuman '{$announcement->title}' dipublikasikan oleh {$request->user()->name}.",
            actor: $request->user(),
        );

        return back()->with('success', 'Pengumuman berhasil diterbitkan.');
    }

    public function update(StoreAnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        $announcement->update($request->validated());

        $this->auditLogService->record(
            action: 'announcement.updated',
            module: 'announcements',
            auditable: $announcement,
            newValues: ['title' => $announcement->title],
            description: "Pengumuman '{$announcement->title}' diperbarui oleh {$request->user()->name}.",
            actor: $request->user(),
        );

        return back()->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(Request $request, Announcement $announcement): RedirectResponse
    {
        $title = $announcement->title;

        $this->auditLogService->record(
            action: 'announcement.deleted',
            module: 'announcements',
            auditable: $announcement,
            oldValues: ['title' => $title],
            description: "Pengumuman '{$title}' dihapus oleh {$request->user()->name}.",
            actor: $request->user(),
        );

        $announcement->delete();

        return back()->with('success', 'Pengumuman berhasil dihapus.');
    }
}
