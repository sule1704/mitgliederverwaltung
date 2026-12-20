<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ! $this->user()->password_locked;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        // Beim Pflichtwechsel (neues oder zurückgesetztes Passwort) ist das aktuelle Passwort nicht nötig.
        if ($this->user()->mustChangePassword()) {
            return [
                'password' => [
                    'required', 'string', 'min:8', 'confirmed',
                    fn (string $attribute, mixed $value, Closure $fail) => Hash::check((string) $value, $this->user()->password)
                        ? $fail('Das neue Passwort muss sich vom aktuellen unterscheiden.')
                        : null,
                ],
            ];
        }

        return [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'current_password' => 'aktuelles Passwort',
            'password' => 'neues Passwort',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.current_password' => 'Das aktuelle Passwort ist falsch.',
            'password.min' => 'Das neue Passwort muss mindestens :min Zeichen lang sein.',
            'password.confirmed' => 'Die Passwort-Bestätigung stimmt nicht überein.',
            'password.different' => 'Das neue Passwort muss sich vom aktuellen unterscheiden.',
        ];
    }
}
