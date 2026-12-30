<?php

namespace Tests\Unit;

use App\Exceptions\WorkoutImageException;
use App\Support\WorkoutCapture\WorkoutReading;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class WorkoutReadingTest extends TestCase
{
    private CarbonImmutable $today;

    protected function setUp(): void
    {
        parent::setUp();

        $this->today = CarbonImmutable::parse('2026-12-30');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function read(array $overrides = []): WorkoutReading
    {
        return WorkoutReading::fromModelData([
            'is_workout' => true,
            'sport' => 'running',
            'date' => '2026-12-11',
            'start_time' => '10:45',
            'distance' => 10.01,
            'distance_unit' => 'km',
            'duration' => '01:03:24',
            'avg_heart_rate' => 149,
            'calories' => 689,
            'cadence' => 174,
            'elevation_gain' => 57.6,
            'elevation_unit' => 'm',
            ...$overrides,
        ], $this->today);
    }

    public function test_maps_a_complete_reading_to_workout_fields(): void
    {
        $this->assertSame([
            'date' => '2026-12-11',
            'type' => 'training_run',
            'start_time' => '10:45',
            'distance' => 10.01,
            'duration' => 3804,
            'avg_heart_rate' => 149,
            'calories' => 689,
            'cadence' => 174,
            'elevation_gain' => 58,
        ], $this->read()->toArray());
    }

    public function test_missing_values_stay_empty(): void
    {
        $reading = $this->read(['start_time' => null, 'calories' => null, 'cadence' => null]);

        $this->assertNull($reading->startTime);
        $this->assertNull($reading->calories);
        $this->assertNull($reading->cadence);
    }

    public function test_converts_miles_and_feet(): void
    {
        $reading = $this->read([
            'distance' => 5,
            'distance_unit' => 'mi',
            'elevation_gain' => 100,
            'elevation_unit' => 'ft',
        ]);

        $this->assertSame(8.05, $reading->distance);
        $this->assertSame(30, $reading->elevationGain);
    }

    public function test_accepts_minutes_and_seconds_duration(): void
    {
        $this->assertSame(2715, $this->read(['duration' => '45:15'])->duration);
    }

    public function test_discards_impossible_values(): void
    {
        $reading = $this->read([
            'date' => '2026-02-30',
            'start_time' => '27:10',
            'distance' => 1500,
            'avg_heart_rate' => 700,
            'calories' => -5,
            'cadence' => 11084,
        ]);

        $this->assertNull($reading->date);
        $this->assertNull($reading->startTime);
        $this->assertNull($reading->distance);
        $this->assertNull($reading->avgHeartRate);
        $this->assertNull($reading->calories);
        $this->assertNull($reading->cadence);
    }

    public function test_does_not_take_the_pace_as_duration(): void
    {
        $this->assertNull($this->read(['duration' => "6'20\""])->duration);
    }

    public function test_discards_a_future_date(): void
    {
        $this->assertNull($this->read(['date' => '2027-01-15'])->date);
    }

    public function test_functional_workouts_have_no_running_metrics(): void
    {
        $reading = $this->read(['sport' => 'functional']);

        $this->assertSame('functional', $reading->type);
        $this->assertNull($reading->distance);
        $this->assertNull($reading->cadence);
        $this->assertNull($reading->elevationGain);
    }

    public function test_rejects_an_image_that_is_not_a_workout(): void
    {
        $this->expectExceptionObject(WorkoutImageException::notAWorkout());

        $this->read(['is_workout' => false]);
    }

    public function test_rejects_other_sports(): void
    {
        $this->expectExceptionObject(WorkoutImageException::unsupportedSport());

        $this->read(['sport' => 'other']);
    }

    public function test_rejects_a_workout_without_any_metric(): void
    {
        $this->expectExceptionObject(WorkoutImageException::unreadable());

        $this->read(['distance' => null, 'duration' => null]);
    }
}
