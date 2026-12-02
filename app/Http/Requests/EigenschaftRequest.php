<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EigenschaftRequest extends FormRequest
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
            'eigenschaftgruppe_id' => ['required', 'integer', 'exists:eigenschaftgruppen,id'],
            'bezeichnung' => [
                'required', 'string', 'max:30',
                Rule::unique('eigenschaften', 'bezeichnung')
                    ->where('eigenschaftgruppe_id', $this->input('eigenschaftgruppe_id'))
                    ->ignore($this->route('eigenschaft')),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['eigenschaftgruppe_id' => 'Gruppe', 'bezeichnung' => 'Bezeichnung'];
    }
}
