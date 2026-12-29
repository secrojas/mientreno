<?php

namespace Tests\Feature;

use App\Enums\Discipline;
use App\Models\Shoe;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DisciplineTest extends TestCase
{
    use RefreshDatabase;

    public function test_functional_workout_is_stored_without_running_data(): void
    {
        $user = User::factory()->create();
        $shoe = Shoe::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->post(route('workouts.store'), [
            'discipline' => 'functional',
            'date' => Carbon::today()->format('Y-m-d'),
            'start_time' => '19:30',
            'duration' => '55:10',
            'avg_heart_rate' => 132,
            'calories' => 420,
            'difficulty' => 4,
            'distance' => 8,
            'shoe_id' => $shoe->id,
        ])->assertSessionHasNoErrors();

        $workout = $user->workouts()->sole();

        $this->assertSame(Discipline::Functional, $workout->discipline);
        $this->assertSame('functional', $workout->type);
        $this->assertSame(3310, $workout->duration);
        $this->assertSame(420, $workout->calories);
        $this->assertEquals(0, $workout->distance);
        $this->assertNull($workout->avg_pace);
        $this->assertNull($workout->shoe_id);
    }

    public function test_running_workout_keeps_distance_and_watch_metrics(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('workouts.store'), [
            'discipline' => 'running',
            'type' => 'long_run',
            'date' => Carbon::today()->format('Y-m-d'),
            'distance' => 10.01,
            'duration' => '1:03:24',
            'calories' => 689,
            'cadence' => 174,
        ])->assertSessionHasNoErrors();

        $workout = $user->workouts()->sole();

        $this->assertSame(Discipline::Running, $workout->discipline);
        $this->assertSame(3804, $workout->duration);
        $this->assertSame(380, $workout->avg_pace);
        $this->assertSame(174, $workout->cadence);
    }

    public function test_running_workout_still_requires_distance_and_valid_duration(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('workouts.store'), [
            'discipline' => 'running',
            'type' => 'long_run',
            'date' => Carbon::today()->format('Y-m-d'),
            'duration' => '1:75:00',
        ])->assertSessionHasErrors(['distance', 'duration']);
    }

    public function test_planned_functional_workout_can_be_completed(): void
    {
        $user = User::factory()->create();
        $workout = Workout::factory()->functional()->planned()->create(['user_id' => $user->id]);

        $this->actingAs($user)->post(route('workouts.mark-completed', $workout), [
            'duration' => '45:00',
            'difficulty' => 3,
        ])->assertSessionHasNoErrors();

        $workout->refresh();

        $this->assertTrue($workout->isCompleted());
        $this->assertSame(2700, $workout->duration);
    }

    public function test_user_cannot_update_another_users_workout(): void
    {
        $workout = Workout::factory()->functional()->create();

        $this->actingAs(User::factory()->create())
            ->put(route('workouts.update', $workout), [])
            ->assertForbidden();
    }

    public function test_workout_screens_render_for_functional_sessions(): void
    {
        $user = User::factory()->create();
        $completed = Workout::factory()->functional()->completed()->create(['user_id' => $user->id, 'date' => Carbon::today()]);
        $planned = Workout::factory()->functional()->planned()->create(['user_id' => $user->id, 'date' => Carbon::today()]);

        $routes = [
            route('dashboard'),
            route('workouts.index'),
            route('workouts.create'),
            route('workouts.edit', $completed),
            route('workouts.mark-completed', $planned),
            route('reports.weekly'),
            route('reports.monthly'),
            route('medical.report'),
        ];

        foreach ($routes as $url) {
            $this->actingAs($user)->get($url)->assertOk()->assertDontSee('0.00 km');
        }
    }
}
