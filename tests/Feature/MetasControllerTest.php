<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Goal;
use App\Models\Race;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MetasControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-03-15 18:00:00'));
    }

    public function test_every_own_race_appears_in_exactly_one_list(): void
    {
        $user = User::factory()->create();
        $race = fn (string $date, string $status) => Race::factory()->create(['user_id' => $user->id, 'date' => $date, 'status' => $status])->id;
        $today = $race('2026-03-15', 'upcoming');
        $future = $race('2026-04-01', 'upcoming');
        $forgotten = $race('2026-03-14', 'upcoming');
        $done = $race('2026-03-15', 'completed');
        $skippedAhead = $race('2026-05-01', 'dns');
        Race::factory()->create(['date' => '2026-04-01']);

        $this->actingAs($user)->get(route('metas.index'))
            ->assertOk()
            ->assertViewHas('upcomingRaces', fn ($races) => $races->pluck('id')->all() === [$today, $future])
            ->assertViewHas('pastRaces', fn ($races) => $races->pluck('id')->all() === [$skippedAhead, $done, $forgotten])
            ->assertSee('hoy');
    }

    public function test_shows_only_own_goals(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->create(['user_id' => $user->id]);
        Goal::factory()->create();

        $this->actingAs($user)->get(route('metas.index'))
            ->assertOk()
            ->assertSee('Constancia')
            ->assertViewHas('goals', fn ($goals) => $goals->pluck('id')->all() === [$goal->id]);
    }

    public function test_guests_cannot_see_it(): void
    {
        $this->get(route('metas.index'))->assertRedirect(route('login'));
    }

    public function test_old_index_urls_redirect_to_metas(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/races')->assertRedirect(route('metas.index'));
        $this->actingAs($user)->get('/goals')->assertRedirect(route('metas.index'));
    }

    public function test_old_business_urls_keep_the_prefix(): void
    {
        $user = User::factory()->create();
        $business = Business::create(['name' => 'Running Club', 'slug' => 'running-club', 'owner_id' => $user->id, 'is_active' => true]);

        $this->actingAs($user)->get('/running-club/races')->assertRedirect(route('business.metas.index', $business->slug));
        $this->actingAs($user)->get('/running-club/goals')->assertRedirect(route('business.metas.index', $business->slug));
        $this->actingAs($user)->get('/running-club/metas')->assertOk();
    }

    public function test_sidebar_has_a_single_metas_entry(): void
    {
        $this->actingAs(User::factory()->create())->get(route('metas.index'))
            ->assertSee('href="'.route('metas.index').'"', false)
            ->assertDontSee('href="'.route('races.index').'"', false)
            ->assertDontSee('href="'.route('goals.index').'"', false);
    }
}
