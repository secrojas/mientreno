<?php

namespace App\Http\Requests;

use App\Enums\ProfileFocus;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
            'focus' => ['sometimes', 'required', Rule::enum(ProfileFocus::class)],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other', 'prefer_not_to_say'])],
            'weight' => ['nullable', 'numeric', 'min:20', 'max:300'],
            'height' => ['nullable', 'integer', 'min:100', 'max:250'],
            'bio' => ['nullable', 'string', 'max:150'],
            'health_insurance_provider' => ['nullable', 'string', 'max:255'],
            'health_insurance_plan' => ['nullable', 'string', 'max:255'],
            'health_insurance_member_number' => ['nullable', 'string', 'max:100'],
        ];
    }
}
