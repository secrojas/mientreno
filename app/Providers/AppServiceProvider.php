<?php

namespace App\Providers;

use App\Contracts\WorkoutImageReader;
use App\Models\Goal;
use App\Models\Race;
use App\Models\Workout;
use App\Observers\GoalObserver;
use App\Observers\RaceObserver;
use App\Observers\WorkoutObserver;
use App\Services\GeminiWorkoutImageReader;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(WorkoutImageReader::class, GeminiWorkoutImageReader::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Workout::observe(WorkoutObserver::class);
        Race::observe(RaceObserver::class);
        Goal::observe(GoalObserver::class);
    }
}
