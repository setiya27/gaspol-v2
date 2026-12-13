<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'status' => session('status'),
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        $user = $request->user();
        if ($user) {
            $user->forceFill([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ])->save();

            $this->auditLogService->record(
                action: 'auth.login',
                module: 'auth',
                auditable: $user,
                newValues: ['ip_address' => $request->ip()],
                description: "Pengguna {$user->name} ({$user->email}) berhasil login.",
                actor: $user,
            );
        }

        return redirect()
            ->intended(route('dashboard'))
            ->with('success', 'Selamat datang di Sistem Informasi GASPOL.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user) {
            $this->auditLogService->record(
                action: 'auth.logout',
                module: 'auth',
                auditable: $user,
                description: "Pengguna {$user->name} ({$user->email}) keluar dari sistem.",
                actor: $user,
            );
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('info', 'Anda telah keluar dari sistem.');
    }
}
