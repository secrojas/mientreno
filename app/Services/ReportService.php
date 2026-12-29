<?php

namespace App\Services;

use App\Enums\TrainingReportPeriod;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class ReportService
{
    protected MetricsService $metricsService;

    public function __construct(MetricsService $metricsService)
    {
        $this->metricsService = $metricsService;
    }

    /**
     * Obtener reporte semanal completo
     */
    public function getWeeklyReport(User $user, ?int $year = null, ?int $week = null): array
    {
        // Usar isoWeekYear e isoWeek para manejar correctamente las semanas al final/inicio del año
        $year = $year ?? now()->isoWeekYear;
        $week = $week ?? now()->isoWeek;

        $cacheKey = "report_weekly_user_{$user->id}_year_{$year}_week_{$week}";
        $cacheTTL = now()->addMinutes(15);

        return Cache::remember($cacheKey, $cacheTTL, function () use ($user, $year, $week) {
            return $this->generateWeeklyReport($user, $year, $week);
        });
    }

    /**
     * Generar reporte semanal (lógica extraída para caching)
     */
    protected function generateWeeklyReport(User $user, int $year, int $week): array
    {

        // Calcular fechas de inicio y fin de la semana (ISO 8601: Lunes a Domingo)
        $startDate = Carbon::now()->setISODate($year, $week)->startOfWeek();
        $endDate = $startDate->copy()->endOfWeek();

        // Obtener workouts del período
        $workouts = $user->workouts()
            ->whereBetween('date', [$startDate, $endDate])
            ->orderBy('date', 'asc')
            ->get();

        // Calcular semana anterior para comparativa (usando ISO 8601)
        $currentPeriod = Carbon::now()->setISODate($year, $week);
        $prevPeriod = $currentPeriod->copy()->subWeek();
        $prevWeek = $prevPeriod->isoWeek;
        $prevYear = $prevPeriod->isoWeekYear;

        $prevStartDate = $prevPeriod->copy()->startOfWeek();
        $prevEndDate = $prevPeriod->copy()->endOfWeek();

        $prevWorkouts = $user->workouts()
            ->whereBetween('date', [$prevStartDate, $prevEndDate])
            ->get();

        // Semana siguiente (para navegación usando ISO 8601)
        $nextPeriod = $currentPeriod->copy()->addWeek();
        $nextWeek = $nextPeriod->isoWeek;
        $nextYear = $nextPeriod->isoWeekYear;

        return [
            'period' => [
                'type' => 'weekly',
                'year' => $year,
                'week' => $week,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'label' => "Semana {$week}, {$year}",
                'prev_year' => $prevYear,
                'prev_week' => $prevWeek,
                'next_year' => $nextYear,
                'next_week' => $nextWeek,
                'is_current_week' => $year === now()->isoWeekYear && $week === now()->isoWeek,
            ],
            'summary' => $this->calculateSummary($workouts),
            'distribution' => $this->getWorkoutDistribution($workouts),
            'comparison' => $this->getComparison(
                $this->calculateSummary($workouts),
                $this->calculateSummary($prevWorkouts)
            ),
            'workouts' => $workouts,
            'insights' => $this->getInsights($workouts, $user),
        ];
    }

    /**
     * Obtener reporte mensual completo
     */
    public function getMonthlyReport(User $user, ?int $year = null, ?int $month = null): array
    {
        $year = $year ?? now()->year;
        $month = $month ?? now()->month;

        $cacheKey = "report_monthly_user_{$user->id}_year_{$year}_month_{$month}";
        $cacheTTL = now()->addMinutes(15);

        return Cache::remember($cacheKey, $cacheTTL, function () use ($user, $year, $month) {
            return $this->generateMonthlyReport($user, $year, $month);
        });
    }

    /**
     * Generar reporte mensual (lógica extraída para caching)
     */
    protected function generateMonthlyReport(User $user, int $year, int $month): array
    {

        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        // Obtener workouts del período
        $workouts = $user->workouts()
            ->whereBetween('date', [$startDate, $endDate])
            ->orderBy('date', 'asc')
            ->get();

        // Calcular mes anterior para comparativa
        $prevMonth = $month - 1;
        $prevYear = $year;
        if ($prevMonth < 1) {
            $prevMonth = 12;
            $prevYear = $year - 1;
        }

        $prevStartDate = Carbon::createFromDate($prevYear, $prevMonth, 1)->startOfMonth();
        $prevEndDate = $prevStartDate->copy()->endOfMonth();

        $prevWorkouts = $user->workouts()
            ->whereBetween('date', [$prevStartDate, $prevEndDate])
            ->get();

        // Mes siguiente (para navegación)
        $nextMonth = $month + 1;
        $nextYear = $year;
        if ($nextMonth > 12) {
            $nextMonth = 1;
            $nextYear = $year + 1;
        }

        $monthName = $startDate->locale('es')->monthName;

        return [
            'period' => [
                'type' => 'monthly',
                'year' => $year,
                'month' => $month,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'label' => ucfirst($monthName)." {$year}",
                'prev_year' => $prevYear,
                'prev_month' => $prevMonth,
                'next_year' => $nextYear,
                'next_month' => $nextMonth,
                'is_current_month' => $year === now()->year && $month === now()->month,
            ],
            'summary' => $this->calculateSummary($workouts),
            'distribution' => $this->getWorkoutDistribution($workouts),
            'comparison' => $this->getComparison(
                $this->calculateSummary($workouts),
                $this->calculateSummary($prevWorkouts)
            ),
            'workouts' => $workouts,
            'insights' => $this->getInsights($workouts, $user),
        ];
    }

    /**
     * Calcular resumen de métricas
     * Solo cuenta workouts completados para métricas (excluye planned y skipped)
     */
    protected function calculateSummary(Collection $workouts): array
    {
        // Filtrar solo workouts completados para métricas
        $completedWorkouts = $workouts->where('status', 'completed');

        $totalDistance = $completedWorkouts->sum('distance');
        $totalDuration = $completedWorkouts->sum('duration');
        $totalSessions = $completedWorkouts->count();
        $avgPace = $completedWorkouts->avg('avg_pace');
        $avgHeartRate = $completedWorkouts->whereNotNull('avg_heart_rate')->avg('avg_heart_rate');
        $elevationGain = $completedWorkouts->sum('elevation_gain');

        return [
            'total_distance' => round($totalDistance, 2),
            'total_duration' => $totalDuration,
            'total_sessions' => $totalSessions,
            'avg_pace' => $avgPace ? round($avgPace) : null,
            'avg_heart_rate' => $avgHeartRate ? round($avgHeartRate) : null,
            'elevation_gain' => $elevationGain,
            'formatted_duration' => $this->metricsService->formatDuration($totalDuration),
            'formatted_pace' => $this->metricsService->formatPace($avgPace ? round($avgPace) : null),
        ];
    }

    /**
     * Obtener distribución de tipos de entrenamientos con porcentajes
     * Solo cuenta workouts completados (excluye planned y skipped)
     */
    public function getWorkoutDistribution(Collection $workouts): array
    {
        // Filtrar solo completados para distribución
        $completedWorkouts = $workouts->where('status', 'completed');

        if ($completedWorkouts->isEmpty()) {
            return [];
        }

        $totalDistance = $completedWorkouts->sum('distance');

        $distribution = $completedWorkouts->groupBy('type')->map(function ($group) use ($totalDistance) {
            $distance = $group->sum('distance');

            return [
                'count' => $group->count(),
                'distance' => round($distance, 2),
                'percentage' => $totalDistance > 0 ? round(($distance / $totalDistance) * 100, 1) : 0,
            ];
        })->toArray();

        return $distribution;
    }

    /**
     * Obtener comparativa entre dos períodos
     */
    public function getComparison(array $current, array $previous): array
    {
        return [
            'distance' => $this->calculateDiff(
                $current['total_distance'],
                $previous['total_distance']
            ),
            'duration' => $this->calculateDiff(
                $current['total_duration'],
                $previous['total_duration'],
                'time'
            ),
            'sessions' => $this->calculateDiff(
                $current['total_sessions'],
                $previous['total_sessions']
            ),
            'pace' => $this->calculatePaceDiff(
                $current['avg_pace'],
                $previous['avg_pace']
            ),
        ];
    }

    /**
     * Calcular diferencia entre dos valores
     */
    protected function calculateDiff($current, $previous, $type = 'number'): array
    {
        $diff = $current - $previous;
        $percentage = $previous > 0 ? (($diff / $previous) * 100) : 0;

        // Determinar tendencia
        $trend = 'stable';
        if (abs($percentage) >= 5) { // Cambio significativo: > 5%
            $trend = $diff > 0 ? 'up' : 'down';
        }

        return [
            'current' => $current,
            'previous' => $previous,
            'diff' => $type === 'time' ? $diff : round($diff, 2),
            'percentage' => round($percentage, 1),
            'trend' => $trend,
            'formatted_diff' => $type === 'time'
                ? $this->metricsService->formatDuration(abs($diff))
                : round($diff, 2),
        ];
    }

    /**
     * Calcular diferencia de pace (lógica invertida: menor es mejor)
     */
    protected function calculatePaceDiff($currentPace, $previousPace): array
    {
        if (! $currentPace || ! $previousPace) {
            return [
                'current' => $currentPace,
                'previous' => $previousPace,
                'diff' => 0,
                'percentage' => 0,
                'trend' => 'stable',
                'improved' => false,
            ];
        }

        $diff = $currentPace - $previousPace; // Positivo = más lento, Negativo = más rápido
        $percentage = abs(($diff / $previousPace) * 100);

        // Para pace, una disminución es mejora
        $improved = $diff < 0;
        $trend = 'stable';
        if ($percentage >= 5) {
            $trend = $improved ? 'up' : 'down'; // up = mejora
        }

        return [
            'current' => round($currentPace),
            'previous' => round($previousPace),
            'diff' => round($diff),
            'percentage' => round($percentage, 1),
            'trend' => $trend,
            'improved' => $improved,
            'formatted_current' => $this->metricsService->formatPace(round($currentPace)),
            'formatted_previous' => $this->metricsService->formatPace(round($previousPace)),
        ];
    }

    /**
     * Generar insights automáticos
     * Solo usa workouts completados para insights (excluye planned y skipped)
     */
    public function getInsights(Collection $workouts, User $user): array
    {
        $insights = [];

        // Filtrar solo completados para insights
        $completedWorkouts = $workouts->where('status', 'completed');

        if ($completedWorkouts->isEmpty()) {
            return $insights;
        }

        // Insight 1: Mejor entrenamiento del período (mayor distancia)
        $bestWorkout = $completedWorkouts->where('distance', '>', 0)->sortByDesc('distance')->first();
        if ($bestWorkout) {
            $insights[] = [
                'icon' => '🏆',
                'message' => "Tu mejor entrenamiento: {$bestWorkout->distance} km el ".
                            $bestWorkout->date->format('d/m'),
            ];
        }

        // Insight 2: Racha de días consecutivos en el período
        $streak = $this->calculatePeriodStreak($completedWorkouts);
        if ($streak >= 3) {
            $insights[] = [
                'icon' => '🔥',
                'message' => "Racha de {$streak} días consecutivos de entrenamiento",
            ];
        }

        // Insight 3: Pace más rápido
        $fastestWorkout = $completedWorkouts->where('avg_pace', '>', 0)->sortBy('avg_pace')->first();
        if ($fastestWorkout) {
            $insights[] = [
                'icon' => '⚡',
                'message' => 'Tu mejor pace: '.$fastestWorkout->formattedPace.
                            ' /km el '.$fastestWorkout->date->format('d/m'),
            ];
        }

        // Insight 4: Tipo de entrenamiento más frecuente
        $typeDistribution = $completedWorkouts->groupBy('type');
        if ($typeDistribution->count() > 1) {
            $mostFrequent = $typeDistribution->sortByDesc(fn ($group) => $group->count())->first();
            if ($mostFrequent && $mostFrequent->count() >= 2) {
                $typeLabel = $mostFrequent->first()->typeLabel;
                $insights[] = [
                    'icon' => '📊',
                    'message' => "Tipo más frecuente: {$typeLabel} ({$mostFrequent->count()} sesiones)",
                ];
            }
        }

        // Insight 5: Entrenamiento más largo
        $longestDuration = $completedWorkouts->sortByDesc('duration')->first();
        if ($longestDuration && $longestDuration->duration >= 3600) { // >= 1 hora
            $insights[] = [
                'icon' => '⏱️',
                'message' => 'Tu sesión más larga: '.$longestDuration->formattedDuration,
            ];
        }

        return $insights;
    }

    /**
     * Obtener reporte médico completo (todos los años)
     */
    public function getMedicalReport(User $user): array
    {
        $cacheKey = "report_medical_user_{$user->id}";

        return Cache::remember($cacheKey, now()->addMinutes(15), function () use ($user) {
            return $this->generateMedicalReport($user);
        });
    }

    /**
     * Generar reporte médico
     */
    protected function generateMedicalReport(User $user): array
    {
        $allWorkouts = $user->workouts()->completed()->orderBy('date', 'asc')->get();

        return [
            'global_summary' => $this->calculateSummary($allWorkouts),
            'monthly_breakdown' => $this->getMonthlyBreakdown($allWorkouts),
            'top_workouts' => $allWorkouts->sortByDesc('distance')->take(10)->values(),
            'hr_stats' => $this->getHeartRateStats($allWorkouts),
            'distribution' => $this->getWorkoutDistribution($allWorkouts),
            'first_workout' => $allWorkouts->first(),
            'generated_at' => now(),
        ];
    }

    /**
     * Obtener detalle de entrenamientos de un período reciente (para reportes médicos compartidos)
     *
     * @return array{period: TrainingReportPeriod, from: Carbon, to: Carbon, summary: array<string, mixed>, hr_stats: array<string, mixed>, weekly_breakdown: array<int, array<string, mixed>>, workouts: Collection<int, \App\Models\Workout>}
     */
    public function getTrainingPeriodReport(User $user, TrainingReportPeriod $period): array
    {
        $from = $period->startDate();
        $to = now()->endOfDay();

        $workouts = $user->workouts()
            ->completed()
            ->whereBetween('date', [$from, $to])
            ->orderByDesc('date')
            ->get();

        return [
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'summary' => $this->calculateSummary($workouts),
            'hr_stats' => $this->getHeartRateStats($workouts),
            'weekly_breakdown' => $this->getWeeklyBreakdown($workouts),
            'workouts' => $workouts,
        ];
    }

    /**
     * Descomponer workouts por semana (lunes a domingo), de la más reciente a la más antigua
     *
     * @return array<int, array<string, mixed>>
     */
    protected function getWeeklyBreakdown(Collection $workouts): array
    {
        return $workouts
            ->groupBy(fn ($w) => $w->date->copy()->startOfWeek()->format('Y-m-d'))
            ->sortKeysDesc()
            ->map(function ($weekWorkouts, $weekStart) {
                $start = Carbon::parse($weekStart);
                $withHR = $weekWorkouts->whereNotNull('avg_heart_rate')->where('avg_heart_rate', '>', 0);

                return array_merge($this->calculateSummary($weekWorkouts), [
                    'week_start' => $start,
                    'week_end' => $start->copy()->endOfWeek(),
                    'avg_heart_rate_week' => $withHR->isNotEmpty() ? round($withHR->avg('avg_heart_rate')) : null,
                ]);
            })
            ->values()
            ->toArray();
    }

    /**
     * Descomponer workouts en tabla mes × año
     */
    protected function getMonthlyBreakdown(Collection $workouts): array
    {
        return $workouts
            ->groupBy(fn ($w) => $w->date->format('Y'))
            ->map(function ($yearWorkouts, $year) {
                return $yearWorkouts
                    ->groupBy(fn ($w) => (int) $w->date->format('n'))
                    ->map(function ($monthWorkouts, $month) use ($year) {
                        $summary = $this->calculateSummary($monthWorkouts);
                        $withHR = $monthWorkouts->whereNotNull('avg_heart_rate')->where('avg_heart_rate', '>', 0);

                        return array_merge($summary, [
                            'year' => (int) $year,
                            'month' => (int) $month,
                            'month_name' => ucfirst(Carbon::createFromDate((int) $year, (int) $month, 1)->locale('es')->monthName),
                            'avg_heart_rate_month' => $withHR->isNotEmpty() ? round($withHR->avg('avg_heart_rate')) : null,
                        ]);
                    })
                    ->sortKeys()
                    ->values()
                    ->toArray();
            })
            ->sortKeys()
            ->toArray();
    }

    /**
     * Estadísticas de frecuencia cardíaca globales
     */
    protected function getHeartRateStats(Collection $workouts): array
    {
        $withHR = $workouts->whereNotNull('avg_heart_rate')->where('avg_heart_rate', '>', 0);

        if ($withHR->isEmpty()) {
            return [];
        }

        return [
            'overall_avg' => round($withHR->avg('avg_heart_rate')),
            'max' => $withHR->max('avg_heart_rate'),
            'min' => $withHR->min('avg_heart_rate'),
            'sessions_with_hr' => $withHR->count(),
        ];
    }

    /**
     * Calcular racha de días consecutivos dentro de un período
     */
    protected function calculatePeriodStreak(Collection $workouts): int
    {
        $dates = $workouts->pluck('date')
            ->map(fn ($date) => $date->format('Y-m-d'))
            ->unique()
            ->sort()
            ->values();

        if ($dates->isEmpty()) {
            return 0;
        }

        $maxStreak = 1;
        $currentStreak = 1;

        for ($i = 1; $i < $dates->count(); $i++) {
            $prevDate = Carbon::parse($dates[$i - 1]);
            $currentDate = Carbon::parse($dates[$i]);

            if ($currentDate->diffInDays($prevDate) === 1) {
                $currentStreak++;
                $maxStreak = max($maxStreak, $currentStreak);
            } else {
                $currentStreak = 1;
            }
        }

        return $maxStreak;
    }
}
