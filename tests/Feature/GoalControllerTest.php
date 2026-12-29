<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\Race;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoalControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'type' => 'distance',
            'title' => '50 km por semana',
            'status' => 'active',
            'target_value' => json_encode(['distance' => 50, 'period' => 'week']),
            ...$overrides,
        ];
    }

    public function test_creates_a_goal_and_returns_to_metas(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('goals.store'), $this->payload())->assertRedirect(route('metas.index'));

        $goal = $user->goals()->sole();
        $this->assertEquals(['distance' => 50, 'period' => 'week'], $goal->target_value);
        $this->assertSame(0, $goal->progress['percentage']);
    }

    public function test_forms_no_longer_offer_races(): void
    {
        $user = User::factory()->create();
        Race::factory()->upcoming()->create(['user_id' => $user->id]);
        $goal = Goal::factory()->create(['user_id' => $user->id]);

        foreach ([route('goals.create'), route('goals.edit', $goal)] as $url) {
            $this->actingAs($user)->get($url)
                ->assertOk()
                ->assertDontSee('name="race_id"', false)
                ->assertDontSee('value="race"', false);
        }

        $this->actingAs($user)
            ->post(route('goals.store'), $this->payload(['type' => 'race', 'target_value' => json_encode(['time' => 3000])]))
            ->assertSessionHasErrors('type');
    }

    public function test_validates_the_target_value_in_spanish(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('goals.store'), $this->payload(['target_value' => json_encode(['distance' => 0, 'period' => 'week'])]))
            ->assertSessionHasErrors(['target_value.distance' => 'La distancia objetivo tiene que ser mayor a cero.']);
    }

    public function test_keeps_what_was_typed_after_a_failed_validation(): void
    {
        $this->actingAs(User::factory()->create())
            ->followingRedirects()
            ->from(route('goals.create'))
            ->post(route('goals.store'), $this->payload(['title' => '', 'target_value' => json_encode(['distance' => 73, 'period' => 'month'])]))
            ->assertOk()
            ->assertSee('value="73"', false);
    }

    public function test_updating_a_goal_keeps_its_linked_race(): void
    {
        $user = User::factory()->create();
        $race = Race::factory()->completed()->create(['user_id' => $user->id]);
        $goal = Goal::factory()->create(['user_id' => $user->id, 'race_id' => $race->id]);

        $this->actingAs($user)->put(route('goals.update', $goal), $this->payload())->assertRedirect(route('metas.index'));

        $this->assertSame($race->id, $goal->refresh()->race_id);
    }

    public function test_deletes_an_own_goal(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->delete(route('goals.destroy', $goal))->assertRedirect(route('metas.index'));

        $this->assertDatabaseMissing('goals', ['id' => $goal->id]);
    }

    public function test_cannot_touch_another_users_goal(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->create(['title' => 'Ajeno']);

        $this->actingAs($user)->get(route('goals.edit', $goal))->assertForbidden();
        $this->actingAs($user)->put(route('goals.update', $goal), $this->payload())->assertForbidden();
        $this->actingAs($user)->delete(route('goals.destroy', $goal))->assertForbidden();
        $this->assertSame('Ajeno', $goal->refresh()->title);
    }
}
