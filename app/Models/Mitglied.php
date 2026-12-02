<?php

namespace App\Models;

use Database\Factories\MitgliedFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'externe_mitgliedsnummer', 'adresstyp_id', 'personenart', 'anrede', 'titel', 'name', 'vorname',
    'adressierungszusatz', 'strasse', 'plz', 'ort', 'staat',
    'zahlungsweg', 'zahlungsrhythmus', 'zahlungstermin', 'mandat_datum', 'mandat_version',
    'mandat_sequence', 'mandat_id', 'bic', 'iban', 'kontoinhaber',
    'ktoi_personenart', 'ktoi_anrede', 'ktoi_titel', 'ktoi_name', 'ktoi_vorname', 'ktoi_strasse',
    'ktoi_adressierungszusatz', 'ktoi_plz', 'ktoi_ort', 'ktoi_staat', 'ktoi_email', 'ktoi_geschlecht',
    'geburtsdatum', 'geschlecht', 'telefon_privat', 'telefon_dienstlich', 'handy', 'email', 'leitweg_id',
    'eintritt', 'beitragsgruppe_id', 'individueller_beitrag', 'austritt', 'kuendigung', 'sterbetag',
    'vermerk1', 'vermerk2', 'eingabedatum', 'letzte_aenderung',
])]
class Mitglied extends Model
{
    /** @use HasFactory<MitgliedFactory> */
    use HasFactory;

    protected $table = 'mitglieder';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mandat_datum' => 'date',
            'geburtsdatum' => 'date',
            'eintritt' => 'date',
            'austritt' => 'date',
            'kuendigung' => 'date',
            'sterbetag' => 'date',
            'eingabedatum' => 'date',
            'letzte_aenderung' => 'date',
            'individueller_beitrag' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Adresstyp, $this>
     */
    public function adresstyp(): BelongsTo
    {
        return $this->belongsTo(Adresstyp::class);
    }

    /**
     * @return BelongsTo<Beitragsgruppe, $this>
     */
    public function beitragsgruppe(): BelongsTo
    {
        return $this->belongsTo(Beitragsgruppe::class);
    }

    /**
     * @return BelongsToMany<Eigenschaft, $this>
     */
    public function eigenschaften(): BelongsToMany
    {
        return $this->belongsToMany(Eigenschaft::class, 'eigenschaft_mitglied');
    }

    /**
     * @return HasMany<ZusatzfeldWert, $this>
     */
    public function zusatzfeldWerte(): HasMany
    {
        return $this->hasMany(ZusatzfeldWert::class);
    }

    /**
     * Mitglieder, die noch nicht (oder erst in der Zukunft) ausgetreten sind.
     *
     * @param  Builder<Mitglied>  $query
     */
    public function scopeAktiv(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('austritt')->orWhere('austritt', '>', now()->toDateString()));
    }

    /**
     * @param  Builder<Mitglied>  $query
     */
    public function scopeAusgetreten(Builder $query): void
    {
        $query->whereNotNull('austritt')->where('austritt', '<=', now()->toDateString());
    }

    public function getVollerNameAttribute(): string
    {
        return trim($this->name.($this->vorname ? ', '.$this->vorname : ''));
    }
}
