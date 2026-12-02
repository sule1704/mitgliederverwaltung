<?php

namespace App\Http\Requests;

use App\Enums\Datentyp;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ZusatzfeldRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:50', 'alpha_dash:ascii', Rule::unique('zusatzfelder', 'name')->ignore($this->route('zusatzfeld'))],
            'label' => ['required', 'string', 'max:50'],
            'datentyp' => ['required', Rule::in(array_keys(Datentyp::options()))],
            'laenge' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'Name', 'label' => 'Bezeichnung', 'datentyp' => 'Datentyp', 'laenge' => 'Länge'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['name.alpha_dash' => 'Der Name darf nur Buchstaben, Ziffern, Bindestrich und Unterstrich enthalten.'];
    }
}
