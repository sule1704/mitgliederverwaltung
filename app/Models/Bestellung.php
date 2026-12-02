<?php

namespace App\Models;

use Database\Factories\BestellungFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'anzahl_tickets', 'summe', 'storniert_am', 'storniert_von_user_id'])]
class Bestellung extends Model
{
    /** @use HasFactory<BestellungFactory> */
    use HasFactory;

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
