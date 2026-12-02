<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EigenschaftgruppeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'bezeichnung' => ['required', 'string', 'max:30', Rule::unique('eigenschaftgruppen', 'bezeichnung')->ignore($this->route('eigenschaftgruppe'))],
            'pflicht' => ['boolean'],
            'max1' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['bezeichnung' => 'Bezeichnung'];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['pflicht' => $this->boolean('pflicht'), 'max1' => $this->boolean('max1')]);
    }
}
