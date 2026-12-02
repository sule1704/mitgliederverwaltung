<?php

namespace App\Http\Requests;

use App\Services\LogoService;
use App\Support\Geld;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PrunksitzungRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100', Rule::unique('veranstaltungen.prunksitzungen', 'name')->ignore($this->route('prunksitzung'))],
            'datum' => ['required', 'date'],
            'einlass' => ['required', 'date_format:H:i'],
            'beginn' => ['required', 'date_format:H:i', 'after:einlass'],
            'preis_normal' => ['required', 'numeric', 'min:0', 'max:99999'],
            'preis_aktiv' => ['required', 'numeric', 'min:0', 'max:99999'],
            'preis_frei' => ['required', 'numeric', 'min:0', 'max:99999'],
            'logo' => ['nullable', 'file', 'extensions:png,jpg,jpeg', 'max:2048'],
            'logo_entfernen' => ['nullable', 'boolean'],
            'saalaufteilung' => ['nullable', 'string', 'max:100', 'regex:/^\d+(,\d+)*(\/\d+(,\d+)*)*$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'Name', 'datum' => 'Datum', 'einlass' => 'Einlass', 'beginn' => 'Beginn', 'saalaufteilung' => 'Saalaufteilung',
            'logo' => 'Logo', 'preis_normal' => 'Preis Normal', 'preis_aktiv' => 'Preis Aktiv', 'preis_frei' => 'Preis Frei'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'Es gibt bereits eine Veranstaltung mit diesem Namen.',
            'beginn.after' => 'Der Beginn muss nach dem Einlass liegen.',
            'logo.extensions' => 'Das Logo muss eine PNG- oder JPG-Datei sein.',
            'logo.max' => 'Das Logo darf höchstens 2 MB groß sein.',
            'preis_normal.required' => 'Bitte den Preis für die Kategorie Normal angeben.',
            'preis_aktiv.required' => 'Bitte den Preis für die Kategorie Aktiv angeben.',
            'preis_frei.required' => 'Bitte den Preis für die Kategorie Frei angeben (0 = kostenlos).',
            'saalaufteilung.regex' => 'Die Saalaufteilung muss so aussehen: 3,4/2,4/3,4 (Tische pro Block, Reihen mit / getrennt).',
        ];
    }

    /**
     * Prüft den Inhalt des Logos (echtes PNG/JPG, Größe), nicht nur die Dateiendung.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            $datei = $this->file('logo');
            if ($datei === null || $validator->errors()->has('logo')) {
                return;
            }

            try {
                app(LogoService::class)->pruefen((string) file_get_contents($datei->getRealPath()));
            } catch (\InvalidArgumentException $e) {
                $validator->errors()->add('logo', $e->getMessage());
            }
        }];
    }

    /**
     * Akzeptiert Eingaben wie 18:30, 18.30, 1830 oder 9:05 und normalisiert sie auf HH:MM.
     */
    protected function prepareForValidation(): void
    {
        foreach (['preis_normal', 'preis_aktiv', 'preis_frei'] as $feld) {
            if ($this->has($feld)) {
                $this->merge([$feld => Geld::normalisieren($this->input($feld))]);
            }
        }

        foreach (['einlass', 'beginn'] as $feld) {
            if (preg_match('/^\s*([01]?\d|2[0-3])\s*[:.,]?\s*([0-5]\d)\s*$/', (string) $this->input($feld), $m)) {
                $this->merge([$feld => sprintf('%02d:%s', $m[1], $m[2])]);
            }
        }
    }
}
