<?php

namespace Tests\Feature;

use App\Models\MedicalAppointment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AppointmentLocalTimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_appointment_stays_upcoming_until_its_local_time(): void
    {
        $appointment = MedicalAppointment::factory()->create(['scheduled_at' => '2027-01-10 15:00']);

        $this->travelTo(Carbon::parse('2027-01-10 17:59', 'UTC'));
        $this->assertSame(1, MedicalAppointment::upcoming()->count());
        $this->assertFalse($appointment->isAwaitingFollowUp());

        $this->travelTo(Carbon::parse('2027-01-10 18:01', 'UTC'));
        $this->assertSame(1, MedicalAppointment::awaitingFollowUp()->count());
        $this->assertTrue($appointment->isAwaitingFollowUp());
    }
}
