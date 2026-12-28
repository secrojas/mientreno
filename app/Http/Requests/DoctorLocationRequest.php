<?php

namespace App\Http\Requests;

use App\Enums\CoverageType;
use App\Models\DoctorLocation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DoctorLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $doctor = $this->route('location')?->doctor ?? $this->route('doctor');

        return $doctor->user_id === $this->user()->id;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'schedule' => ['nullable', 'string', 'max:255'],
            'modality' => ['sometimes', 'required', Rule::in(array_keys(DoctorLocation::MODALITIES))],
            'booking_method' => ['nullable', 'string', 'max:255'],
            'booking_url' => ['nullable', 'url:http,https', 'max:2048'],
            'coverage' => ['sometimes', 'required', Rule::enum(CoverageType::class)],
            'coverage_note' => ['nullable', 'string', 'max:255'],
            'coverage_verified_at' => ['nullable', 'date', 'before_or_equal:today'],
            'consultation_fee' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Ponele un nombre al lugar de atención.',
            'booking_url.url' => 'Ingresá un link que empiece con http o https.',
        ];
    }
}
