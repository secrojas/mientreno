<?php

namespace Tests\Feature;

use App\Models\Race;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkoutRaceLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_edit_form_keeps_a_past_linked_race_selected(): void
    {
        $user = User::factory()->create();
        $past = Race::factory()->completed()->create(['user_id' => $user->id]);
        Race::factory()->upcoming()->create(['user_id' => $user->id]);
        $workout = Workout::factory()->completed()->create(['user_id' => $user->id, 'race_id' => $past->id]);

        $html = $this->actingAs($user)->get(route('workouts.edit', $workout))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<option value="'.$past->id.'"\s+selected/', $html);
    }

    public function test_cannot_link_another_users_race(): void
    {
        $user = User::factory()->create();
        $foreign = Race::factory()->create();
        $workout = Workout::factory()->completed()->create(['user_id' => $user->id]);
        $payload = ['date' => '2026-03-01', 'type' => 'long_run', 'distance' => 10, 'duration' => 3600, 'difficulty' => 3, 'race_id' => $foreign->id];

        $this->actingAs($user)->post(route('workouts.store'), $payload)->assertSessionHasErrors('race_id');
        $this->actingAs($user)->put(route('workouts.update', $workout), $payload)->assertSessionHasErrors('race_id');
    }
}
