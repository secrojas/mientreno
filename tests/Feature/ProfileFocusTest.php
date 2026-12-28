<?php

namespace Tests\Feature;

use App\Enums\MedicalDocumentType;
use App\Enums\ProfileFocus;
use App\Models\Business;
use App\Models\MedicalAppointment;
use App\Models\MedicalDocument;
use App\Models\MedicalOrder;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileFocusTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_default_to_training_focus(): void
    {
        $this->assertSame(ProfileFocus::Training, User::factory()->create()->refresh()->focus);
    }

    public function test_focus_can_be_changed_from_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'focus' => ProfileFocus::Health->value,
        ])->assertSessionHasNoErrors();

        $this->assertSame(ProfileFocus::Health, $user->refresh()->focus);
    }

    public function test_profile_rejects_unknown_focus(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'focus' => 'otro',
        ])->assertSessionHasErrors('focus');
    }

    public function test_training_focus_keeps_training_dashboard_and_menu_first(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertViewIs('dashboard')
            ->assertSeeInOrder(['data-nav="training-primary"', 'data-nav="health-secondary"'], false)
            ->assertSee(route('medical.index'));
    }

    public function test_health_focus_shows_health_dashboard_and_menu_first(): void
    {
        $user = User::factory()->healthFocus()->create();

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertViewIs('dashboard-health')
            ->assertSeeInOrder(['data-nav="health-primary"', 'data-nav="training-secondary"'], false)
            ->assertSee(route('workouts.index'));
    }

    public function test_health_dashboard_lists_only_own_records(): void
    {
        $user = User::factory()->healthFocus()->create();
        MedicalDocument::factory()->for($user)->create(['title' => 'Mi ergometria']);
        MedicalOrder::factory()->for($user)->create(['title' => 'Mi orden']);
        MedicalDocument::factory()->create(['title' => 'Estudio ajeno']);
        MedicalOrder::factory()->create(['title' => 'Orden ajena']);

        $this->actingAs($user)->get('/dashboard')
            ->assertSee('Mi ergometria')
            ->assertSee('Mi orden')
            ->assertDontSee('Estudio ajeno')
            ->assertDontSee('Orden ajena');
    }

    public function test_health_dashboard_alerts_expired_and_expiring_documents(): void
    {
        $user = User::factory()->healthFocus()->create();
        MedicalDocument::factory()->for($user)->create([
            'type' => MedicalDocumentType::FitnessCertificate,
            'expires_at' => now()->addDays(10),
        ]);
        MedicalDocument::factory()->for($user)->create([
            'type' => MedicalDocumentType::BloodTest,
            'expires_at' => now()->subDays(10),
        ]);
        MedicalDocument::factory()->for($user)->create([
            'type' => MedicalDocumentType::Ecg,
            'expires_at' => now()->addYear(),
        ]);

        $alerts = $this->actingAs($user)->get('/dashboard')->viewData('health')['alerts'];

        $this->assertEqualsCanonicalizing(
            [MedicalDocumentType::FitnessCertificate, MedicalDocumentType::BloodTest],
            $alerts->pluck('type')->all()
        );
    }

    public function test_renewed_certificate_silences_the_old_one(): void
    {
        $user = User::factory()->healthFocus()->create();

        foreach ([now()->subMonth(), now()->addYear()] as $expiresAt) {
            MedicalDocument::factory()->for($user)->create([
                'type' => MedicalDocumentType::FitnessCertificate,
                'expires_at' => $expiresAt,
            ]);
        }

        $this->assertCount(0, $this->actingAs($user)->get('/dashboard')->viewData('health')['alerts']);
    }

    public function test_training_dashboard_shows_health_strip_only_with_documents(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')->assertDontSee('data-health-strip', false);

        MedicalDocument::factory()->for($user)->create();

        $this->actingAs($user)->get('/dashboard')->assertSee('data-health-strip', false);
    }

    public function test_training_summary_is_hidden_for_health_users_without_workouts(): void
    {
        $user = User::factory()->healthFocus()->create();

        $this->actingAs($user)->get('/salud')->assertDontSee('Resumen de Entrenamiento');

        Workout::factory()->for($user)->create(['status' => 'completed']);

        $this->actingAs($user)->get('/salud')->assertSee('Resumen de Entrenamiento');
    }

    public function test_health_dashboard_lists_own_upcoming_appointments(): void
    {
        $user = User::factory()->healthFocus()->create();
        MedicalAppointment::factory()->for($user)->create(['reason' => 'Control anual', 'doctor_id' => null, 'scheduled_at' => now()->addWeek()]);
        MedicalAppointment::factory()->create(['reason' => 'Turno ajeno', 'doctor_id' => null, 'scheduled_at' => now()->addWeek()]);

        $this->actingAs($user)->get('/dashboard')
            ->assertSee('Control anual')
            ->assertDontSee('Turno ajeno')
            ->assertSee(route('medical.appointments.index'));
    }

    public function test_health_focus_works_inside_a_business(): void
    {
        $business = Business::create(['name' => 'Equipo Uno']);
        $user = User::factory()->healthFocus()->create(['business_id' => $business->id, 'role' => 'runner']);

        $this->actingAs($user)->get("/{$business->slug}/dashboard")
            ->assertOk()
            ->assertViewIs('dashboard-health');
    }
}
