<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class StoreWorkoutRequest extends WorkoutRequest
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
            'status' => ['nullable', 'in:planned,completed'],
            'duration' => ['nullable', 'integer', 'min:0'],
            'difficulty' => ['nullable', 'integer', 'min:1', 'max:5'],
            'race_id' => ['nullable', Rule::exists('races', 'id')->where('user_id', $this->user()->id)],
        ];
    }
}
