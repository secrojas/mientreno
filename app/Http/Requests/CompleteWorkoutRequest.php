<?php

namespace App\Http\Requests;

class CompleteWorkoutRequest extends WorkoutRequest
{
    protected function isFunctional(): bool
    {
        return $this->route('workout')->isFunctional();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->metricRules(),
            'duration' => ['required', 'integer', 'min:0'],
            'difficulty' => ['required', 'integer', 'min:1', 'max:5'],
        ];
    }
}
