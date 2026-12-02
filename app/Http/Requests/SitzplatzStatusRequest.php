<?php

namespace App\Http\Requests;

use App\Models\Sitzplatz;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SitzplatzStatusRequest extends FormRequest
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
            'plaetze' => ['required', 'array', 'min:1', 'max:1000'],
            'plaetze.*' => ['integer'],
            'status' => ['required', Rule::in(array_keys(Sitzplatz::STATUS))],
            'kategorie' => ['nullable', Rule::in(array_keys(Sitzplatz::KATEGORIEN))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'plaetze.required' => 'Bitte zuerst Plätze im Stuhlplan auswählen.',
            'plaetze.min' => 'Bitte zuerst Plätze im Stuhlplan auswählen.',
            'status.in' => 'Ungültiger Status.',
            'kategorie.in' => 'Ungültige Kategorie.',
        ];
    }
}
