<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'is_active' => $user->is_active,
                    'last_login_at' => $user->last_login_at?->toIso8601String(),
                    'roles' => $user->getRoleNames()->values()->all(),
                    'primary_role' => $user->primaryRole()?->value,
                    'primary_role_label' => $user->primaryRoleLabel(),
                    'primary_role_color' => $user->primaryRole()?->badgeColor() ?? 'slate',
                    'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
                    'unread_notifications_count' => $user->unreadNotifications()->count(),
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
                'info' => fn () => $request->session()->get('info'),
            ],
            'appConfig' => [
                'name' => config('app.name'),
                'program_name' => config('gaspol.program_name'),
                'program_full_name' => config('gaspol.program_full_name'),
                'study_program' => config('gaspol.study_program'),
                'faculty' => config('gaspol.faculty'),
                'institution' => config('gaspol.institution'),
                'mbkm_url' => config('gaspol.mbkm_url'),
                'policy_reference' => config('gaspol.policy_reference'),
            ],
            'ziggy' => fn () => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
        ];
    }
}
