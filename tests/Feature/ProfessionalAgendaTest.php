<?php

namespace Tests\Feature;

use App\Enums\CoverageType;
use App\Enums\DoctorStatus;
use App\Models\Doctor;
use App\Models\DoctorLocation;
use App\Models\MedicalAppointment;
use App\Models\MedicalDocument;
use App\Models\MedicalOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfessionalAgendaTest extends TestCase
{
    use RefreshDatabase;

    public function test_professional_can_have_several_specialties(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('medical.doctors.store'), [
            'name' => 'Dra. Ana Ruiz',
            'specialties' => ['Cardiología'],
            'other_specialties' => 'Deportología, cardiología',
            'status' => DoctorStatus::Interested->value,
            'whatsapp' => '+54 9 11 1234-5678',
            'website' => 'https://example.com',
        ])->assertSessionHasNoErrors();

        $doctor = $user->doctors()->sole();
        $this->assertSame(['Cardiología', 'Deportología'], $doctor->specialties);
        $this->assertSame('Cardiología, Deportología', $doctor->specialty);
        $this->assertSame(DoctorStatus::Interested, $doctor->status);
        $this->assertSame('https://wa.me/5491112345678', $doctor->whatsappUrl());
    }

    public function test_specialties_can_be_cleared(): void
    {
        $doctor = Doctor::factory()->create(['specialty' => 'Cardiología']);

        $this->actingAs($doctor->user)->put(route('medical.doctors.update', $doctor), [
            'name' => $doctor->name,
            'other_specialties' => '',
        ]);

        $this->assertNull($doctor->refresh()->specialty);
        $this->assertSame([], $doctor->specialties);
    }

    public function test_only_web_links_are_accepted(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('medical.doctors.store'), [
            'name' => 'Dra. Ana Ruiz',
            'website' => 'javascript://alert(1)',
        ])->assertSessionHasErrors('website');
    }

    public function test_index_lists_only_own_professionals(): void
    {
        $user = User::factory()->create();
        Doctor::factory()->for($user)->create(['name' => 'Profesional propio']);
        Doctor::factory()->create(['name' => 'Profesional ajeno']);

        $this->actingAs($user)->get(route('medical.doctors.index'))
            ->assertOk()
            ->assertSee('Profesional propio')
            ->assertDontSee('Profesional ajeno');
    }

    public function test_index_filters_by_status_specialty_and_coverage(): void
    {
        $user = User::factory()->create();
        $covered = Doctor::factory()->for($user)->create(['specialties' => ['Cardiología', 'Deportología']]);
        $private = Doctor::factory()->for($user)->create(['specialty' => 'Nutrición', 'status' => DoctorStatus::Interested]);
        DoctorLocation::factory()->for($covered)->create(['coverage' => CoverageType::Covers]);
        DoctorLocation::factory()->for($private)->create(['coverage' => CoverageType::Private]);

        $ids = fn (array $filters) => $this->actingAs($user)
            ->get(route('medical.doctors.index', $filters))
            ->viewData('doctors')->pluck('id')->all();

        $this->assertSame([$covered->id], $ids(['covered' => 1]));
        $this->assertSame([$covered->id], $ids(['specialty' => 'Deportología']));
        $this->assertSame([$private->id], $ids(['status' => DoctorStatus::Interested->value]));
    }

    public function test_show_gathers_the_history_with_the_professional(): void
    {
        $doctor = Doctor::factory()->create();
        $own = ['user_id' => $doctor->user_id, 'doctor_id' => $doctor->id];
        MedicalAppointment::factory()->create([...$own, 'reason' => 'Control del corazon']);
        MedicalDocument::factory()->create([...$own, 'title' => 'Ergometria anual']);
        MedicalOrder::factory()->create([...$own, 'title' => 'Orden de laboratorio']);
        DoctorLocation::factory()->for($doctor)->create(['name' => 'Sanatorio Central']);

        $this->actingAs($doctor->user)->get(route('medical.doctors.show', $doctor))
            ->assertOk()
            ->assertSee('Control del corazon')
            ->assertSee('Ergometria anual')
            ->assertSee('Orden de laboratorio')
            ->assertSee('Sanatorio Central');
    }

    public function test_show_and_locations_are_private(): void
    {
        $location = DoctorLocation::factory()->create();
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get(route('medical.doctors.show', $location->doctor))->assertForbidden();
        $this->actingAs($intruder)->post(route('medical.doctors.locations.store', $location->doctor), ['name' => 'X'])->assertForbidden();
        $this->actingAs($intruder)->put(route('medical.doctors.locations.update', $location), ['name' => 'X'])->assertForbidden();
        $this->actingAs($intruder)->delete(route('medical.doctors.locations.destroy', $location))->assertForbidden();
        $this->assertModelExists($location);
    }

    public function test_location_remembers_which_insurance_was_checked(): void
    {
        $user = User::factory()->create(['health_insurance_provider' => 'OSDE', 'health_insurance_plan' => '310']);
        $doctor = Doctor::factory()->for($user)->create();

        $this->actingAs($user)->post(route('medical.doctors.locations.store', $doctor), [
            'name' => 'Consultorio',
            'coverage' => CoverageType::Covers->value,
        ])->assertSessionHasNoErrors();

        $location = $doctor->locations()->sole();
        $this->assertSame('OSDE 310', $location->coverage_insurance);
        $this->assertTrue($location->coverage_verified_at->isToday());
        $this->assertFalse($location->isCoverageOutdatedFor($user));

        $user->update(['health_insurance_provider' => 'Swiss Medical']);
        $this->assertTrue($location->isCoverageOutdatedFor($user));

        $this->actingAs($user)->put(route('medical.doctors.locations.update', $location), [
            'name' => 'Consultorio nuevo',
            'coverage' => CoverageType::Covers->value,
            'coverage_verified_at' => $location->coverage_verified_at->format('Y-m-d'),
        ]);

        $this->assertSame('OSDE 310', $location->refresh()->coverage_insurance);
    }

    public function test_location_can_be_deleted(): void
    {
        $location = DoctorLocation::factory()->create();

        $this->actingAs($location->doctor->user)->delete(route('medical.doctors.locations.destroy', $location))->assertRedirect();

        $this->assertModelMissing($location);
    }

    public function test_new_appointment_takes_the_address_of_the_professional_location(): void
    {
        $doctor = Doctor::factory()->create(['address' => null]);
        DoctorLocation::factory()->for($doctor)->create(['address' => 'Av. Siempre Viva 742']);

        $this->actingAs($doctor->user)->post(route('medical.appointments.store'), [
            'doctor_id' => $doctor->id,
            'scheduled_at' => now()->addWeek()->format('Y-m-d H:i'),
        ]);

        $this->assertSame('Av. Siempre Viva 742', $doctor->medicalAppointments()->sole()->location);
    }

    public function test_migration_keeps_existing_specialty_and_address(): void
    {
        $migration = require database_path('migrations/2026_12_28_000002_add_agenda_fields_to_doctors_table.php');
        $doctor = Doctor::factory()->create(['specialty' => 'Cardiología', 'address' => 'Calle 1']);
        $doctor->getConnection()->table('doctors')->where('id', $doctor->id)->update(['specialties' => null]);

        $migration->backfill();

        $this->assertSame(['Cardiología'], $doctor->refresh()->specialties);
        $this->assertSame('Calle 1', $doctor->locations()->sole()->address);
    }
}
