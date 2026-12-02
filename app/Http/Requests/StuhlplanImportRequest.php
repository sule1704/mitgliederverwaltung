<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StuhlplanImportRequest extends FormRequest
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
            'datei' => ['required', 'file', 'extensions:xlsx,ods', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['datei' => 'Datei'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'datei.extensions' => 'Bitte eine .xlsx- oder .ods-Datei wählen.',
            'datei.max' => 'Die Datei darf höchstens 5 MB groß sein.',
        ];
    }
}
