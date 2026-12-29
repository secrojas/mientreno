<?php

namespace Tests\Feature;

use App\Models\MedicalAppointment;
use App\Models\MedicalAppointmentTask;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-03-31 12:00:00'));
    }

    public function test_month_is_compared_against_the_same_stretch_of_the_previous_one(): void
    {
        $user = User::factory()->create();
        $run = ['user_id' => $user->id, 'distance' => 10, 'duration' => 3600];

        Workout::factory()->completed()->create([...$run, 'date' => '2026-03-31', 'type' => 'long_run']);
        Workout::factory()->functional()->completed()->create(['user_id' => $user->id, 'date' => '2026-03-02', 'duration' => 1800, 'calories' => 300]);
        Workout::factory()->completed()->create([...$run, 'date' => '2026-02-28', 'type' => 'long_run']);
        Workout::factory()->completed()->create([...$run, 'date' => '2026-01-31', 'type' => 'long_run']);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('month', fn (array $month) => $month['sessions'] === 2
                && $month['running'] === 1
                && $month['functional'] === 1
                && $month['pace'] === 360
                && $month['calories'] === 300)
            ->assertViewHas('previousMonth', fn (array $month) => $month['sessions'] === 1)
            ->assertSee('Funcional 1');
    }

    public function test_health_agenda_shows_only_own_relevant_items(): void
    {
        $user = User::factory()->create();
        $soon = MedicalAppointment::factory()->create(['user_id' => $user->id, 'scheduled_at' => '2026-04-10 10:00:00', 'status' => 'scheduled']);
        MedicalAppointment::factory()->create(['user_id' => $user->id, 'scheduled_at' => '2026-06-10 10:00:00', 'status' => 'scheduled']);
        MedicalAppointment::factory()->create(['user_id' => $user->id, 'scheduled_at' => '2026-03-15 10:00:00', 'status' => 'cancelled']);
        MedicalAppointment::factory()->create(['scheduled_at' => '2026-04-10 10:00:00', 'status' => 'scheduled']);
        $task = MedicalAppointmentTask::factory()->create(['medical_appointment_id' => $soon->id, 'due_date' => '2026-04-01', 'completed_at' => null]);
        MedicalAppointmentTask::factory()->create(['due_date' => '2026-04-01', 'completed_at' => null]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('agenda', fn (array $agenda) => $agenda['appointments']->pluck('id')->all() === [$soon->id]
                && $agenda['tasks']->pluck('id')->all() === [$task->id])
            ->assertSee('Salud este mes');
    }

    public function test_health_block_is_hidden_without_health_data(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('data-health-strip', false);
    }
}
