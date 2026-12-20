<?php

namespace App\Models;

use Database\Factories\BestellungFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'anzahl_tickets', 'summe', 'status', 'storniert_am', 'storniert_von_user_id'])]
class Bestellung extends Model
{
    /** @use HasFactory<BestellungFactory> */
    use HasFactory;

    public const UNBEZAHLT = 'unbezahlt';

    public const BEZAHLT = 'bezahlt';

    public const GEDRUCKT = 'gedruckt';

    /**
     * Status in der Reihenfolge des Ablaufs: unbezahlt, bezahlt, gedruckt.
     *
     * @var array<string, string>
     */
    public const STATUS = [
        self::UNBEZAHLT => 'Unbezahlt',
        self::BEZAHLT => 'Bezahlt',
        self::GEDRUCKT => 'Gedruckt',
    ];

    protected $connection = 'veranstaltungen';

    protected $table = 'bestellungen';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['summe' => 'decimal:2', 'storniert_am' => 'datetime'];
    }

    /**
     * @return HasMany<Bestellposition, $this>
     */
    public function positionen(): HasMany
    {
        return $this->hasMany(Bestellposition::class);
    }

    /**
     * @return HasMany<BestellungMitglied, $this>
     */
    public function mitglieder(): HasMany
    {
        return $this->hasMany(BestellungMitglied::class);
    }

    /**
     * Veranstaltungsjahre der Bestellung: Jahre der Prunksitzungen ihrer Positionen. Sind die Veranstaltungen
     * nicht mehr vorhanden, gilt das Jahr der Bestellung.
     *
     * @return array<int, int>
     */
    public function jahre(): array
    {
        $jahre = $this->positionen
            ->map(fn (Bestellposition $position) => $position->prunksitzung?->datum?->year)
            ->filter()->unique()->sort()->values()->all();

        return $jahre !== [] ? $jahre : [(int) $this->created_at->year];
    }

    public function istUnbezahlt(): bool
    {
        return $this->status === self::UNBEZAHLT;
    }

    /**
     * Mitglieder lassen sich nur einer unbezahlten, nicht stornierten Bestellung zuordnen.
     */
    public function mitgliederAenderbar(): bool
    {
        return ! $this->istStorniert() && $this->istUnbezahlt();
    }

    public function istStorniert(): bool
    {
        return $this->storniert_am !== null;
    }

    /**
     * Bestellungen, die nicht storniert wurden.
     *
     * @param  Builder<Bestellung>  $query
     */
    public function scopeAktiv(Builder $query): void
    {
        $query->whereNull('storniert_am');
    }
}
