<?php

namespace App\Http\Requests;

class UpdateWorkoutRequest extends WorkoutRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->metricRules(),
            'date' => ['required', 'date'],
            'type' => $this->typeRules(),
            'duration' => ['required', 'integer', 'min:0'],
            'difficulty' => ['required', 'integer', 'min:1', 'max:5'],
            'race_id' => ['nullable', 'exists:races,id'],
        ];
    }
}
