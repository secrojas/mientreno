<?php

namespace Tests\Feature;

use App\Models\Race;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RaceControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return ['name' => 'Media de la ciudad', 'distance' => 21.1, 'date' => '2026-06-07', 'status' => 'upcoming', ...$overrides];
    }

    public function test_stores_times_typed_as_hours_minutes_and_seconds(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('races.store'), $this->payload(['target_time' => '1:45:30', 'actual_time' => '48:05']))
            ->assertRedirect(route('metas.index'));

        $this->assertDatabaseHas('races', ['user_id' => $user->id, 'target_time' => 6330, 'actual_time' => 2885]);
    }

    public function test_edit_form_shows_times_formatted_even_after_a_failed_validation(): void
    {
        $user = User::factory()->create();
        $race = Race::factory()->create(['user_id' => $user->id, 'target_time' => 3804]);

        $this->actingAs($user)->get(route('races.edit', $race))->assertOk()->assertSee('value="1:03:24"', false);

        $this->actingAs($user)
            ->followingRedirects()
            ->from(route('races.edit', $race))
            ->put(route('races.update', $race), $this->payload(['name' => '', 'target_time' => '2:00:00']))
            ->assertSee('Indicá el nombre de la carrera.')
            ->assertSee('value="2:00:00"', false);
    }

    public function test_rejects_a_malformed_time(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('races.store'), $this->payload(['target_time' => '1:75:00']))
            ->assertSessionHasErrors(['target_time' => 'El tiempo objetivo tiene que tener el formato h:mm:ss.']);
    }

    public function test_updates_and_deletes_an_own_race(): void
    {
        $user = User::factory()->create();
        $race = Race::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->get(route('races.create'))->assertOk();
        $this->actingAs($user)
            ->put(route('races.update', $race), $this->payload(['target_time' => '']))
            ->assertRedirect(route('metas.index'));
        $this->assertNull($race->refresh()->target_time);

        $this->actingAs($user)->delete(route('races.destroy', $race))->assertRedirect(route('metas.index'));
        $this->assertDatabaseMissing('races', ['id' => $race->id]);
    }

    public function test_cannot_touch_another_users_race(): void
    {
        $user = User::factory()->create();
        $race = Race::factory()->create(['name' => 'Ajena']);

        $this->actingAs($user)->get(route('races.edit', $race))->assertForbidden();
        $this->actingAs($user)->put(route('races.update', $race), $this->payload())->assertForbidden();
        $this->actingAs($user)->delete(route('races.destroy', $race))->assertForbidden();
        $this->assertSame('Ajena', $race->refresh()->name);
    }
}
