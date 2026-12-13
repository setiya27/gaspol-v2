<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $notifications = $user->notifications()
            ->latest('created_at')
            ->paginate(15)
            ->through(static fn (DatabaseNotification $notif): array => [
                'id' => $notif->id,
                'title' => $notif->data['title'] ?? 'Notifikasi GASPOL',
                'message' => $notif->data['message'] ?? '',
                'category' => $notif->data['category'] ?? 'info',
                'action_url' => $notif->data['action_url'] ?? null,
                'read_at' => $notif->read_at?->toIso8601String(),
                'created_at' => $notif->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Notifications/Index', [
            'notifications' => $notifications,
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    public function markAsRead(Request $request, string $notificationId): RedirectResponse
    {
        $notification = $request->user()
            ->notifications()
            ->whereKey($notificationId)
            ->firstOrFail();

        $notification->markAsRead();

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Seluruh notifikasi telah ditandai sudah dibaca.');
    }
}
