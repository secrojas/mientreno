<?php

namespace App\Http\Requests;

use App\Enums\DoctorStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDoctorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Une las especialidades tildadas con las escritas a mano, sin repetidas.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->has('other_specialties') && ! $this->has('specialties')) {
            return;
        }

        $this->merge([
            'specialties' => collect((array) $this->input('specialties', []))
                ->merge(explode(',', (string) $this->input('other_specialties')))
                ->map(fn ($specialty) => trim((string) $specialty))
                ->filter()
                ->unique(fn (string $specialty) => mb_strtolower($specialty))
                ->values()
                ->all(),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'specialty' => ['nullable', 'string', 'max:255'],
            'specialties' => ['sometimes', 'array', 'max:4'],
            'specialties.*' => ['string', 'max:60'],
            'status' => ['sometimes', 'required', Rule::enum(DoctorStatus::class)],
            'license_number' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:50'],
            'whatsapp' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url:http,https', 'max:2048'],
            'referred_by' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Ingresá el nombre del profesional.',
            'specialties.max' => 'Podés cargar hasta 4 especialidades.',
            'website.url' => 'Ingresá un link que empiece con http o https.',
        ];
    }
}
