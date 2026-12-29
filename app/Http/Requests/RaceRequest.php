<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ParsesDurations;
use App\Models\Race;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RaceRequest extends FormRequest
{
    use ParsesDurations;

    public function authorize(): bool
    {
        $race = $this->route('race');

        return $race === null || $race->user_id === $this->user()->id;
    }

    protected function prepareForValidation(): void
    {
        $this->mergeDurations('target_time', 'actual_time');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'distance' => ['required', 'numeric', 'min:0.1', 'max:999'],
            'date' => ['required', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
            'target_time' => ['nullable', 'integer', 'min:1'],
            'actual_time' => ['nullable', 'integer', 'min:1'],
            'position' => ['nullable', 'integer', 'min:1'],
            'status' => ['required', Rule::in(array_keys(Race::statusOptions()))],
            'notes' => ['nullable', 'string', 'max:20000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Indicá el nombre de la carrera.',
            'name.max' => 'El nombre no puede superar los 255 caracteres.',
            'distance.required' => 'Indicá la distancia.',
            'distance.numeric' => 'La distancia tiene que ser un número.',
            'distance.min' => 'La distancia tiene que ser de al menos 0,1 km.',
            'distance.max' => 'La distancia no puede superar los 999 km.',
            'date.required' => 'Indicá la fecha de la carrera.',
            'date.date' => 'La fecha no es válida.',
            'location.max' => 'La ubicación no puede superar los 255 caracteres.',
            'target_time.integer' => 'El tiempo objetivo tiene que tener el formato h:mm:ss.',
            'target_time.min' => 'El tiempo objetivo tiene que ser mayor a cero.',
            'actual_time.integer' => 'El tiempo real tiene que tener el formato h:mm:ss.',
            'actual_time.min' => 'El tiempo real tiene que ser mayor a cero.',
            'position.integer' => 'La posición tiene que ser un número entero.',
            'position.min' => 'La posición tiene que ser 1 o más.',
            'status.required' => 'Elegí el estado de la carrera.',
            'status.in' => 'El estado de la carrera no es válido.',
            'notes.max' => 'Las notas no pueden superar los 20000 caracteres.',
        ];
    }
}
