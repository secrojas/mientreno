<?php

namespace App\Http\Requests\Auth\v1;

use App\Enums\ProfileFocus;
use App\Support\InvitationToken;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'focus' => ['required', Rule::enum(ProfileFocus::class)],
            'is_coach' => ['nullable', 'boolean'],
            'invitation_token' => [
                'nullable',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (InvitationToken::businessId($value) === null) {
                        $fail('El link de invitación no es válido. Pedile uno nuevo a tu entrenador.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'focus.required' => 'Elegí para qué vas a usar MiEntreno.',
        ];
    }
}
