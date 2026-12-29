<?php

namespace App\Http\Requests;

use App\Models\Goal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        $goal = $this->route('goal');

        return $goal === null || $goal->user_id === $this->user()->id;
    }

    /**
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        $data = $this->all();

        if (is_string($data['target_value'] ?? null)) {
            $data['target_value'] = json_decode($data['target_value'], true) ?? $data['target_value'];
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $targetRules = match ($this->input('type')) {
            'distance' => [
                'target_value.distance' => ['required', 'numeric', 'gt:0'],
                'target_value.period' => ['required', 'in:week,month,year'],
            ],
            'pace' => [
                'target_value.pace' => ['required', 'integer', 'min:1'],
            ],
            'frequency' => [
                'target_value.sessions' => ['required', 'integer', 'min:1'],
                'target_value.period' => ['required', 'in:week,month,year'],
            ],
            default => [],
        };

        return [
            'type' => ['required', Rule::in(array_keys(Goal::typeOptions()))],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'target_value' => ['required', 'array'],
            ...$targetRules,
            'target_date' => ['nullable', 'date'],
            'start_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_keys(Goal::statusOptions()))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Elegí el tipo de objetivo.',
            'type.in' => 'El tipo de objetivo no es válido.',
            'title.required' => 'Indicá el título del objetivo.',
            'title.max' => 'El título no puede superar los 255 caracteres.',
            'description.max' => 'La descripción no puede superar los 5000 caracteres.',
            'target_value.required' => 'Indicá el valor objetivo.',
            'target_value.array' => 'El valor objetivo no es válido.',
            'target_value.distance.required' => 'Indicá la distancia objetivo.',
            'target_value.distance.numeric' => 'La distancia objetivo tiene que ser un número.',
            'target_value.distance.gt' => 'La distancia objetivo tiene que ser mayor a cero.',
            'target_value.pace.required' => 'Indicá el pace objetivo.',
            'target_value.pace.integer' => 'El pace objetivo no es válido.',
            'target_value.pace.min' => 'El pace objetivo tiene que ser mayor a cero.',
            'target_value.sessions.required' => 'Indicá la cantidad de sesiones.',
            'target_value.sessions.integer' => 'Las sesiones tienen que ser un número entero.',
            'target_value.sessions.min' => 'Indicá al menos una sesión.',
            'target_value.period.required' => 'Elegí el período.',
            'target_value.period.in' => 'El período no es válido.',
            'target_date.date' => 'La fecha límite no es válida.',
            'start_date.date' => 'La fecha de inicio no es válida.',
            'status.required' => 'Elegí el estado del objetivo.',
            'status.in' => 'El estado del objetivo no es válido.',
        ];
    }
}
