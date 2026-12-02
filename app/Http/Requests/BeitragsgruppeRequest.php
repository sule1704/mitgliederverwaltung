<?php

namespace App\Http\Requests;

use App\Enums\Beitragsart;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BeitragsgruppeRequest extends FormRequest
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
            'bezeichnung' => ['required', 'string', 'max:30'],
            'betrag' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'beitragsart' => ['required', Rule::in(array_keys(Beitragsart::options()))],
            'notiz' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['bezeichnung' => 'Bezeichnung', 'betrag' => 'Betrag', 'beitragsart' => 'Beitragsart', 'notiz' => 'Notiz'];
    }
}
