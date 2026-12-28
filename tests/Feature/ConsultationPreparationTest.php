<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\MedicalAppointment;
use App\Models\MedicalDocument;
use App\Models\ReportShare;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsultationPreparationTest extends TestCase
{
    use RefreshDatabase;

    public function test_studies_of_the_professional_come_preselected(): void
    {
        $doctor = Doctor::factory()->create();
        $appointment = MedicalAppointment::factory()->for($doctor->user)->create(['doctor_id' => $doctor->id]);
        $own = MedicalDocument::factory()->for($doctor->user)->create(['doctor_id' => $doctor->id, 'issued_at' => now()->subYears(3)]);
        MedicalDocument::factory()->for($doctor->user)->create(['issued_at' => now()->subYears(3)]);

        $response = $this->actingAs($doctor->user)->get(route('medical.appointments.prepare', $appointment))->assertOk();

        $this->assertSame([$own->id], $response->viewData('selectedIds'));
    }

    public function test_saving_builds_one_report_and_shares_questions(): void
    {
        $user = User::factory()->create();
        $appointment = MedicalAppointment::factory()->for($user)->create();
        $document = MedicalDocument::factory()->for($user)->create(['title' => 'Ergometria previa']);

        $payload = ['questions' => 'Puedo correr un maraton?', 'document_ids' => [$document->id], 'training_period_months' => 3];

        $this->actingAs($user)->put(route('medical.appointments.prepare.update', $appointment), $payload)->assertSessionHasNoErrors();
        $this->actingAs($user)->put(route('medical.appointments.prepare.update', $appointment), [...$payload, 'share' => '1'])
            ->assertSessionHas('share_url');

        $this->assertSame(1, $user->medicalDocumentGroups()->count());
        $this->assertSame(1, ReportShare::count());

        $this->get('/share/'.ReportShare::sole()->token)
            ->assertOk()
            ->assertSee('Puedo correr un maraton?')
            ->assertSee('Ergometria previa');
    }

    public function test_foreign_appointments_and_documents_are_rejected(): void
    {
        $user = User::factory()->create();
        $appointment = MedicalAppointment::factory()->for($user)->create();
        $foreign = MedicalDocument::factory()->create();

        $this->actingAs($user)->put(route('medical.appointments.prepare.update', $appointment), ['document_ids' => [$foreign->id]])
            ->assertSessionHasErrors('document_ids.0');

        $this->actingAs($foreign->user)->get(route('medical.appointments.prepare', $appointment))->assertForbidden();
        $this->actingAs($foreign->user)->put(route('medical.appointments.prepare.update', $appointment), [])->assertForbidden();
    }
}
