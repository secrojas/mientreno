<?php

namespace App\Http\Controllers;

use App\Enums\ShoeCondition;
use App\Models\Shoe;
use App\Services\HealthSummaryService;
use App\Services\MetricsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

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

        $cacheKey = "dashboard_data_user_{$user->id}_week_".now()->weekOfYear();
        $cacheTTL = now()->addMinutes(5);

        $dashboardData = Cache::remember($cacheKey, $cacheTTL, function () use ($user) {
            // Métricas de la semana usando el service
            $weekStats = $this->metricsService->getWeeklyMetrics($user);

            // Últimos 5 entrenamientos (with eager loading)
            $recentWorkouts = $this->metricsService->getRecentWorkouts($user, 5);

            // Próxima carrera
            $nextRace = $user->races()->upcoming()->first();

            // Objetivos activos (with eager loading for race relationship)
            $activeGoals = $user->goals()->with('race')->active()->limit(3)->get();

            // Estadísticas de cumplimiento de la semana
            $weeklyCompletion = [
                'planned' => $user->workouts()->thisWeekPlanned()->count(),
                'completed' => $user->workouts()->thisWeekCompleted()->count(),
                'skipped' => $user->workouts()->thisWeek()->skipped()->count(),
            ];
            $weeklyCompletion['total'] = $weeklyCompletion['planned'] + $weeklyCompletion['completed'];
            $weeklyCompletion['percentage'] = $weeklyCompletion['total'] > 0
                ? round(($weeklyCompletion['completed'] / $weeklyCompletion['total']) * 100)
                : 0;

            return compact('weekStats', 'recentWorkouts', 'nextRace', 'activeGoals', 'weeklyCompletion');
        });

        $dashboardData['shoesNeedingAttention'] = $user->shoes()
            ->active()
            ->withUsageStats()
            ->get()
            ->filter(fn (Shoe $shoe) => in_array($shoe->condition(), [ShoeCondition::NearLimit, ShoeCondition::Worn], true))
            ->values();

        return view('dashboard', [...$dashboardData, 'health' => $health]);
    }
}
