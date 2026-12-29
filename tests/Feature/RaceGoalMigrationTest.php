<?php

namespace Tests\Feature;

use App\Models\Race;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class RaceGoalMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate:fresh');
        $this->migration()->down();
    }

    protected function tearDown(): void
    {
        RefreshDatabaseState::$migrated = false;
        parent::tearDown();
    }

    private function migration(): object
    {
        return require database_path('migrations/2026_12_29_000002_move_race_goals_to_races.php');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function raceGoal(User $user, array $attributes = [], int $time = 3000): int
    {
        return DB::table('goals')->insertGetId([
            'user_id' => $user->id,
            'race_id' => null,
            'type' => 'race',
            'title' => 'Sub 50 en 10K',
            'description' => 'Salir tranquilo los primeros 3 km.',
            'target_value' => json_encode(['time' => $time]),
            'target_date' => '2026-05-10',
            'status' => 'active',
            ...$attributes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function race(User $user, array $attributes = []): Race
    {
        return Race::factory()->create(['user_id' => $user->id, 'date' => '2026-05-10', 'target_time' => null, 'notes' => null, ...$attributes]);
    }

    private function assertGoalTypeRejectsRace(): void
    {
        $this->assertStringNotContainsString("'race'", collect(Schema::getColumns('goals'))->firstWhere('name', 'type')['type']);
    }

    public function test_linked_goal_moves_time_and_description_to_its_race(): void
    {
        $user = User::factory()->create();
        $race = $this->race($user, ['date' => '2026-08-01', 'notes' => 'Retirar kit el sábado.']);
        $this->race($user);
        $goalId = $this->raceGoal($user, ['race_id' => $race->id]);

        $this->migration()->up();

        $race->refresh();
        $this->assertSame(3000, $race->target_time);
        $this->assertStringStartsWith('Retirar kit el sábado.', $race->notes);
        $this->assertStringContainsString('Sub 50 en 10K (Activo)', $race->notes);
        $this->assertStringContainsString('Salir tranquilo los primeros 3 km.', $race->notes);
        $this->assertStringNotContainsString('Tiempo del objetivo', $race->notes);
        $this->assertDatabaseMissing('goals', ['id' => $goalId]);
        $this->assertDatabaseHas('goals_race_backup', ['id' => $goalId, 'race_id' => $race->id, 'migrated_race_id' => $race->id, 'type' => 'race']);
        $this->assertGoalTypeRejectsRace();
    }

    public function test_orphan_goals_match_the_race_on_the_same_date_or_two_days_off(): void
    {
        $user = User::factory()->create();
        $sameDay = $this->race($user);
        $twoDaysOff = $this->race($user, ['date' => '2026-09-12']);
        $this->raceGoal($user);
        $this->raceGoal($user, ['target_date' => '2026-09-10'], 6000);
        DB::table('goals')->insert(['user_id' => $user->id, 'type' => 'distance', 'title' => 'Volumen', 'target_value' => json_encode(['distance' => 50, 'period' => 'week'])]);

        $this->migration()->up();

        $this->assertSame(3000, $sameDay->refresh()->target_time);
        $this->assertSame(6000, $twoDaysOff->refresh()->target_time);
        $this->assertSame(['distance'], DB::table('goals')->pluck('type')->all());
        $this->assertDatabaseCount('goals_race_backup', 2);
    }

    public function test_race_keeps_its_own_target_time_and_notes_record_the_goal_time(): void
    {
        $user = User::factory()->create();
        $race = $this->race($user, ['target_time' => 2900]);
        $this->raceGoal($user, ['race_id' => $race->id], 3723);

        $this->migration()->up();

        $race->refresh();
        $this->assertSame(2900, $race->target_time);
        $this->assertStringContainsString('Tiempo del objetivo: 1:02:03', $race->notes);
    }

    public function test_aborts_without_changes_when_a_goal_has_no_matching_race(): void
    {
        $user = User::factory()->create();
        $race = $this->race($user);
        $this->raceGoal($user);
        $this->raceGoal($user, ['target_date' => '2026-05-13']);

        $this->assertMigrationAborts($race, 2);
    }

    public function test_aborts_when_two_races_fall_within_the_tolerance(): void
    {
        $user = User::factory()->create();
        $race = $this->race($user);
        $this->race($user, ['date' => '2026-05-11']);
        $this->raceGoal($user);

        $this->assertMigrationAborts($race, 1);
    }

    public function test_another_users_race_is_never_matched(): void
    {
        $user = User::factory()->create();
        $foreign = $this->race(User::factory()->create());
        $this->raceGoal($user, ['race_id' => $foreign->id]);

        $this->assertMigrationAborts($foreign, 1);
    }

    public function test_aborts_when_two_goals_would_compete_for_the_race_target_time(): void
    {
        $user = User::factory()->create();
        $race = $this->race($user);
        $this->raceGoal($user, ['race_id' => $race->id], 3000);
        $this->raceGoal($user, ['race_id' => $race->id], 2800);

        $this->assertMigrationAborts($race, 2);
    }

    public function test_can_run_again_and_be_reverted(): void
    {
        $user = User::factory()->create();
        $race = $this->race($user, ['notes' => 'Original']);
        $goalId = $this->raceGoal($user, ['race_id' => $race->id]);

        $this->migration()->up();
        $notes = $race->refresh()->notes;
        $this->migration()->up();

        $this->assertSame($notes, $race->refresh()->notes);
        $this->assertDatabaseCount('goals_race_backup', 1);

        $this->migration()->down();

        $this->assertSame('Original', $race->refresh()->notes);
        $this->assertNull($race->target_time);
        $this->assertDatabaseHas('goals', ['id' => $goalId, 'type' => 'race', 'race_id' => $race->id]);
        $this->assertFalse(Schema::hasTable('goals_race_backup'));
    }

    private function assertMigrationAborts(Race $race, int $goals): void
    {
        try {
            $this->migration()->up();
            $this->fail('La migración tenía que abortar.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('no se modificó nada', $exception->getMessage());
        }

        $this->assertNull($race->refresh()->target_time);
        $this->assertNull($race->notes);
        $this->assertSame($goals, DB::table('goals')->where('type', 'race')->count());
        $this->assertFalse(Schema::hasTable('goals_race_backup'));
    }
}
