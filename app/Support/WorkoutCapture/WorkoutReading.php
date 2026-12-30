<?php

namespace App\Support\WorkoutCapture;

use App\Enums\Discipline;
use App\Exceptions\WorkoutImageException;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Datos leídos de una captura, ya normalizados a las unidades de la app.
 * Lo que no se pudo leer, o no es un valor posible, queda en null.
 */
final readonly class WorkoutReading
{
    private const KM_PER_MILE = 1.609344;

    private const METERS_PER_FOOT = 0.3048;

    private function __construct(
        public string $type,
        public ?string $date,
        public ?string $startTime,
        public ?float $distance,
        public ?int $duration,
        public ?int $avgHeartRate,
        public ?int $calories,
        public ?int $cadence,
        public ?int $elevationGain,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws WorkoutImageException
     */
    public static function fromModelData(array $data, CarbonInterface $today): self
    {
        if (($data['is_workout'] ?? false) !== true) {
            throw WorkoutImageException::notAWorkout();
        }

        $type = match ($data['sport'] ?? null) {
            'running' => 'training_run',
            'functional' => Discipline::Functional->value,
            default => throw WorkoutImageException::unsupportedSport(),
        };

        $isRunning = $type !== Discipline::Functional->value;

        $reading = new self(
            type: $type,
            date: self::date($data['date'] ?? null, $today),
            startTime: self::startTime($data['start_time'] ?? null),
            distance: $isRunning ? self::distance($data['distance'] ?? null, $data['distance_unit'] ?? null) : null,
            duration: self::duration($data['duration'] ?? null),
            avgHeartRate: self::integer($data['avg_heart_rate'] ?? null, 40, 250),
            calories: self::integer($data['calories'] ?? null, 0, 10000),
            cadence: $isRunning ? self::integer($data['cadence'] ?? null, 0, 300) : null,
            elevationGain: $isRunning ? self::elevation($data['elevation_gain'] ?? null, $data['elevation_unit'] ?? null) : null,
        );

        if ($reading->distance === null && $reading->duration === null) {
            throw WorkoutImageException::unreadable();
        }

        return $reading;
    }

    /**
     * @return array{date: ?string, type: string, start_time: ?string, distance: ?float, duration: ?int, avg_heart_rate: ?int, calories: ?int, cadence: ?int, elevation_gain: ?int}
     */
    public function toArray(): array
    {
        return [
            'date' => $this->date,
            'type' => $this->type,
            'start_time' => $this->startTime,
            'distance' => $this->distance,
            'duration' => $this->duration,
            'avg_heart_rate' => $this->avgHeartRate,
            'calories' => $this->calories,
            'cadence' => $this->cadence,
            'elevation_gain' => $this->elevationGain,
        ];
    }

    private static function date(mixed $value, CarbonInterface $today): ?string
    {
        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts)) {
            return null;
        }

        if (! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return null;
        }

        return CarbonImmutable::parse($value)->toDateString() <= $today->toDateString() ? $value : null;
    }

    private static function startTime(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) ? $value : null;
    }

    private static function duration(mixed $value): ?int
    {
        if (! is_string($value) || ! preg_match('/^(?:(\d{1,2}):)?([0-5]?\d):([0-5]\d)$/', $value, $parts)) {
            return null;
        }

        $seconds = (int) $parts[1] * 3600 + (int) $parts[2] * 60 + (int) $parts[3];

        return $seconds > 0 ? $seconds : null;
    }

    private static function distance(mixed $value, mixed $unit): ?float
    {
        if (! is_numeric($value)) {
            return null;
        }

        $kilometers = round($unit === 'mi' ? $value * self::KM_PER_MILE : (float) $value, 2);

        return $kilometers > 0 && $kilometers <= 999 ? $kilometers : null;
    }

    private static function elevation(mixed $value, mixed $unit): ?int
    {
        if (! is_numeric($value)) {
            return null;
        }

        $meters = $unit === 'ft' ? $value * self::METERS_PER_FOOT : (float) $value;

        return self::integer($meters, 0, 20000);
    }

    private static function integer(mixed $value, int $min, int $max): ?int
    {
        if (! is_numeric($value)) {
            return null;
        }

        $rounded = (int) round((float) $value);

        return $rounded >= $min && $rounded <= $max ? $rounded : null;
    }
}
