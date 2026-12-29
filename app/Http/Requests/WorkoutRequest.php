<?php

namespace App\Http\Requests;

use App\Enums\Discipline;
use App\Models\Workout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class WorkoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        $workout = $this->route('workout');

        return $workout === null || $workout->user_id === $this->user()->id;
    }

    protected function isFunctional(): bool
    {
        return $this->input('discipline') === Discipline::Functional->value
            || $this->input('type') === Discipline::Functional->value;
    }

    protected function prepareForValidation(): void
    {
        $duration = $this->input('duration');

        if (is_string($duration) && preg_match('/^(?:(\d{1,2}):)?([0-5]?\d):([0-5]\d)$/', trim($duration), $parts)) {
            $this->merge(['duration' => (int) $parts[1] * 3600 + (int) $parts[2] * 60 + (int) $parts[3]]);
        }

        if ($this->isFunctional()) {
            $this->merge([
                'type' => Discipline::Functional->value,
                'distance' => 0,
                'elevation_gain' => null,
                'cadence' => null,
                'race_id' => null,
                'shoe_id' => null,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function metricRules(): array
    {
        return [
            'distance' => ['required', 'numeric', 'min:0', 'max:999'],
            'avg_heart_rate' => ['nullable', 'integer', 'min:40', 'max:250'],
            'calories' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'cadence' => ['nullable', 'integer', 'min:0', 'max:300'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'elevation_gain' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'shoe_id' => ['nullable', Rule::exists('shoes', 'id')->where('user_id', $this->user()->id)],
        ];
    }

    /**
     * @return array<int, mixed>
     */
    protected function typeRules(): array
    {
        return ['required', Rule::in(array_keys(Workout::typeLabels()))];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.required' => 'Indicá la fecha del entrenamiento.',
            'type.required' => 'Elegí el tipo de entrenamiento.',
            'type.in' => 'El tipo de entrenamiento no es válido.',
            'distance.required' => 'Indicá la distancia.',
            'duration.required' => 'Indicá la duración.',
            'duration.integer' => 'La duración tiene que tener el formato h:mm:ss.',
            'difficulty.required' => 'Indicá el esfuerzo percibido.',
            'start_time.date_format' => 'La hora tiene que tener el formato hh:mm.',
        ];
    }
}
