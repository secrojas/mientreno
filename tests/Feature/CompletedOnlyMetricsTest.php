<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\User;
use App\Models\Workout;
use App\Services\GoalProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CompletedOnlyMetricsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, array<string, int|string>, int}>
     */
    public static function goalProvider(): array
    {
        return [
            'distance' => ['distanceGoal', ['distance' => 50, 'period' => 'week'], 10],
            'frequency' => ['frequencyGoal', ['sessions' => 4, 'period' => 'week'], 1],
            'pace' => ['paceGoal', ['pace' => 300], 360],
        ];
    }

    /**
     * @param  array<string, int|string>  $target
     */
    #[DataProvider('goalProvider')]
    public function test_goal_progress_ignores_planned_and_skipped_workouts(string $state, array $target, int $expected): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->{$state}()->create(['user_id' => $user->id, 'target_value' => $target]);

        $attributes = ['user_id' => $user->id, 'date' => Carbon::today(), 'distance' => 10];

        Workout::factory()->completed()->create([...$attributes, 'avg_pace' => 360]);
        Workout::factory()->planned()->create([...$attributes, 'avg_pace' => 200]);
        Workout::factory()->skipped()->create([...$attributes, 'avg_pace' => 200]);

        $progress = app(GoalProgressService::class)->calculateProgress($goal);

        $this->assertEquals($expected, $progress['current_value']);
    }

    public function test_dashboard_totals_only_count_completed_workouts(): void
    {
        $user = User::factory()->create();
        $attributes = ['user_id' => $user->id, 'date' => Carbon::today()];

        Workout::factory()->completed()->create([...$attributes, 'distance' => 10]);
        Workout::factory()->planned()->create([...$attributes, 'distance' => 7]);
        Workout::factory()->skipped()->create([...$attributes, 'distance' => 5]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSeeInOrder(['Total entrenamientos', '>1<', 'Total kilómetros', '10.0 km'], false);
    }

    public function test_workout_form_keeps_duration_after_a_validation_error(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->withSession(['_old_input' => ['duration' => 3804]])
            ->get(route('workouts.create'));

        $response->assertOk();
        $this->assertDurationFields($response->getContent(), 1, 3, 24);
    }

    public function test_edit_form_keeps_the_corrected_duration_after_a_validation_error(): void
    {
        $user = User::factory()->create();
        $workout = Workout::factory()->completed()->create(['user_id' => $user->id, 'duration' => 1800]);

        $response = $this->actingAs($user)
            ->withSession(['_old_input' => ['duration' => 3804]])
            ->get(route('workouts.edit', $workout));

        $response->assertOk();
        $this->assertDurationFields($response->getContent(), 1, 3, 24);
    }

    public function test_race_form_accepts_a_distance_outside_the_common_ones(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('races.create'))
            ->assertOk()
            ->assertSee('list="common-distances"', false);

        $this->actingAs($user)->post(route('races.store'), [
            'name' => 'Trail',
            'distance' => 27.5,
            'date' => Carbon::today()->addMonth()->format('Y-m-d'),
            'status' => 'upcoming',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('races', ['user_id' => $user->id, 'distance' => 27.5]);
    }

    private function assertDurationFields(string $html, int $hours, int $minutes, int $seconds): void
    {
        foreach (['hours' => $hours, 'minutes' => $minutes, 'seconds' => $seconds] as $id => $value) {
            $this->assertMatchesRegularExpression('/id="'.$id.'"[^>]*value="'.$value.'"/', $html);
        }
    }
}
