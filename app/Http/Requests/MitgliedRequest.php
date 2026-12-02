<?php

namespace App\Http\Requests;

use App\Enums\Datentyp;
use App\Enums\Geschlecht;
use App\Enums\Zahlungsrhythmus;
use App\Enums\Zahlungstermin;
use App\Enums\Zahlungsweg;
use App\Models\Eigenschaftgruppe;
use App\Models\Zusatzfeld;
use App\Rules\Iban;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MitgliedRequest extends FormRequest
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
        $geschlecht = Rule::in(array_keys(Geschlecht::options()));

        return array_merge($this->zusatzfeldRules(), [
            'eigenschaften' => ['nullable', 'array'],
            'eigenschaften.*' => ['integer', 'exists:eigenschaften,id'],
            'zusatzfelder' => ['nullable', 'array'],
            'externe_mitgliedsnummer' => ['nullable', 'string', 'max:50'],
            'adresstyp_id' => ['required', 'integer', 'exists:adresstypen,id'],
            'personenart' => ['required', Rule::in(['n', 'j'])],
            'anrede' => ['nullable', 'string', 'max:40'],
            'titel' => ['nullable', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:40'],
            'vorname' => ['nullable', 'string', 'max:40'],
            'adressierungszusatz' => ['nullable', 'string', 'max:40'],
            'strasse' => ['required', 'string', 'max:40'],
            'plz' => ['required', 'string', 'max:10'],
            'ort' => ['required', 'string', 'max:40'],
            'staat' => ['nullable', 'string', 'max:50'],
            'geburtsdatum' => ['nullable', 'date', 'before_or_equal:today'],
            'geschlecht' => ['nullable', $geschlecht],
            'telefon_privat' => ['nullable', 'string', 'max:20'],
            'telefon_dienstlich' => ['nullable', 'string', 'max:20'],
            'handy' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'leitweg_id' => ['nullable', 'string', 'max:50'],
            'vermerk1' => ['nullable', 'string', 'max:2000'],
            'vermerk2' => ['nullable', 'string', 'max:2000'],

            'zahlungsweg' => ['nullable', Rule::in(array_merge([Zahlungsweg::STANDARD], array_keys(Zahlungsweg::options())))],
            'zahlungsrhythmus' => ['nullable', Rule::in(array_keys(Zahlungsrhythmus::options()))],
            'zahlungstermin' => ['nullable', Rule::in(array_keys(Zahlungstermin::options()))],
            'iban' => [
                Rule::requiredIf(fn () => (int) $this->input('zahlungsweg') === Zahlungsweg::BASISLASTSCHRIFT),
                'nullable', 'string', 'max:34', new Iban,
            ],
            'bic' => ['nullable', 'string', 'max:11'],
            'kontoinhaber' => ['nullable', 'string', 'max:70'],
            'mandat_id' => ['nullable', 'string', 'max:35'],
            'mandat_version' => ['nullable', 'integer', 'min:0'],
            'mandat_datum' => ['nullable', 'date'],
            'mandat_sequence' => ['nullable', 'string', 'max:4'],
            'ktoi_personenart' => ['nullable', Rule::in(['n', 'j'])],
            'ktoi_anrede' => ['nullable', 'string', 'max:40'],
            'ktoi_titel' => ['nullable', 'string', 'max:40'],
            'ktoi_name' => ['nullable', 'string', 'max:40'],
            'ktoi_vorname' => ['nullable', 'string', 'max:40'],
            'ktoi_strasse' => ['nullable', 'string', 'max:40'],
            'ktoi_adressierungszusatz' => ['nullable', 'string', 'max:40'],
            'ktoi_plz' => ['nullable', 'string', 'max:10'],
            'ktoi_ort' => ['nullable', 'string', 'max:40'],
            'ktoi_staat' => ['nullable', 'string', 'max:50'],
            'ktoi_email' => ['nullable', 'email', 'max:255'],
            'ktoi_geschlecht' => ['nullable', $geschlecht],

            'beitragsgruppe_id' => ['nullable', 'integer', 'exists:beitragsgruppen,id'],
            'eintritt' => ['nullable', 'date'],
            'austritt' => ['nullable', 'date', 'after_or_equal:eintritt'],
            'kuendigung' => ['nullable', 'date'],
            'sterbetag' => ['nullable', 'date'],
            'individueller_beitrag' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function zusatzfeldRules(): array
    {
        $rules = [];
        foreach (Zusatzfeld::all() as $feld) {
            $rules["zusatzfelder.{$feld->id}"] = match ($feld->datentyp) {
                Datentyp::DATUM => ['nullable', 'date'],
                Datentyp::GANZZAHL => ['nullable', 'integer', 'between:-2147483648,2147483647'],
                Datentyp::WAEHRUNG => ['nullable', 'numeric', 'between:-9999999999999,9999999999999'],
                Datentyp::JANEIN => ['nullable', 'boolean'],
                default => ['nullable', 'string', 'max:'.($feld->laenge > 0 ? $feld->laenge : 1000)],
            };
        }

        return $rules;
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            $selected = collect($this->input('eigenschaften', []))->map(fn ($id) => (int) $id);

            foreach (Eigenschaftgruppe::with('eigenschaften:id,eigenschaftgruppe_id')->get() as $gruppe) {
                $count = $gruppe->eigenschaften->pluck('id')->intersect($selected)->count();
                if ($gruppe->pflicht && $count === 0) {
                    $validator->errors()->add('eigenschaften', "Aus der Gruppe „{$gruppe->bezeichnung}“ muss mindestens eine Eigenschaft gewählt werden.");
                }
                if ($gruppe->max1 && $count > 1) {
                    $validator->errors()->add('eigenschaften', "Aus der Gruppe „{$gruppe->bezeichnung}“ darf höchstens eine Eigenschaft gewählt werden.");
                }
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return Zusatzfeld::pluck('label', 'id')->mapWithKeys(fn ($label, $id) => ["zusatzfelder.{$id}" => $label])->all() + [
            'adresstyp_id' => 'Adresstyp', 'personenart' => 'Personenart', 'name' => 'Name', 'vorname' => 'Vorname',
            'strasse' => 'Straße', 'plz' => 'PLZ', 'ort' => 'Ort', 'geburtsdatum' => 'Geburtsdatum',
            'email' => 'E-Mail', 'iban' => 'IBAN', 'bic' => 'BIC', 'eintritt' => 'Eintritt', 'austritt' => 'Austritt',
            'beitragsgruppe_id' => 'Beitragsgruppe', 'individueller_beitrag' => 'individueller Beitrag',
            'ktoi_email' => 'E-Mail des Kontoinhabers', 'mandat_datum' => 'Mandatsdatum',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'iban.required' => 'Für Basislastschrift ist eine IBAN erforderlich.',
            'austritt.after_or_equal' => 'Der Austritt darf nicht vor dem Eintritt liegen.',
            'geburtsdatum.before_or_equal' => 'Das Geburtsdatum darf nicht in der Zukunft liegen.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('iban')) {
            $this->merge(['iban' => strtoupper(str_replace(' ', '', (string) $this->input('iban')))]);
        }
    }
}
