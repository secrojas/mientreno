<?php

namespace App\Http\Controllers;

use App\Enums\ShoeCondition;
use App\Models\Shoe;
use App\Services\HealthSummaryService;
use App\Services\MetricsService;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    protected $metricsService;

    public function __construct(MetricsService $metricsService, private HealthSummaryService $healthSummary)
    {
        $this->metricsService = $metricsService;
    }

    public function index()
    {
        $user = Auth::user();
        $health = $this->healthSummary->for($user);

        if ($user->prioritizesHealth()) {
            return view('dashboard-health', compact('health'));
        }

        $today = today();

        $dashboardData = [
            'week' => $this->metricsService->getPeriodSummary($user, $today->copy()->startOfWeek(), $today),
            'previousWeek' => $this->metricsService->getPeriodSummary($user, $today->copy()->subWeek()->startOfWeek(), $today->copy()->subWeek()),
            'month' => $this->metricsService->getPeriodSummary($user, $today->copy()->startOfMonth(), $today),
            'previousMonth' => $this->metricsService->getPeriodSummary($user, $today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->subMonthNoOverflow()),
            'recentWorkouts' => $user->workouts()->completed()->orderByDesc('date')->orderByDesc('start_time')->limit(5)->get(),
            'nextRace' => $user->races()->upcoming()->first(),
            'activeGoals' => $user->goals()->with('race')->active()->limit(3)->get(),
            'agenda' => $this->healthSummary->agenda($user),
        ];

        $weeklyCompletion = [
            'planned' => $user->workouts()->thisWeekPlanned()->count(),
            'completed' => $user->workouts()->thisWeekCompleted()->count(),
            'skipped' => $user->workouts()->thisWeek()->skipped()->count(),
        ];
        $weeklyCompletion['total'] = $weeklyCompletion['planned'] + $weeklyCompletion['completed'];
        $weeklyCompletion['percentage'] = $weeklyCompletion['total'] > 0
            ? round(($weeklyCompletion['completed'] / $weeklyCompletion['total']) * 100)
            : 0;
        $dashboardData['weeklyCompletion'] = $weeklyCompletion;

        $dashboardData['shoesNeedingAttention'] = $user->shoes()
            ->active()
            ->withUsageStats()
            ->get()
            ->filter(fn (Shoe $shoe) => in_array($shoe->condition(), [ShoeCondition::NearLimit, ShoeCondition::Worn], true))
            ->values();

        return view('dashboard', [...$dashboardData, 'health' => $health]);
    }
}
