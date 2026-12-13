<?php

namespace App\Http\Controllers;

use App\Services\DashboardAnalyticsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardAnalyticsService $analyticsService,
    ) {}

    public function __invoke(Request $request): Response
    {
        $payload = $this->analyticsService->buildForUser(
            user: $request->user(),
            filters: $request->only(['period_id', 'angkatan', 'kelas', 'lecturer_id', 'participant_status']),
        );

        return Inertia::render('Dashboard/Index', $payload);
    }
}
