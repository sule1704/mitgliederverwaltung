<?php

namespace App\Models;

use Database\Factories\PrunksitzungFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['name', 'datum', 'einlass', 'beginn', 'preis_normal', 'preis_aktiv', 'preis_frei', 'saalaufteilung'])]
class Prunksitzung extends Model
{
    /** @use HasFactory<PrunksitzungFactory> */
    use HasFactory;

    public const DEFAULT_EINLASS = '18:30';

    public const DEFAULT_BEGINN = '19:31';

    protected $connection = 'veranstaltungen';

    protected $table = 'prunksitzungen';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'datum' => 'date',
            'preis_normal' => 'decimal:2',
            'preis_aktiv' => 'decimal:2',
            'preis_frei' => 'decimal:2',
        ];
    }

    /**
     * @return HasMany<Sitzplatz, $this>
     */
    public function sitzplaetze(): HasMany
    {
        return $this->hasMany(Sitzplatz::class);
    }

    /**
     * @return HasOne<PrunksitzungLogo, $this>
     */
    public function logo(): HasOne
    {
        return $this->hasOne(PrunksitzungLogo::class);
    }

    /**
     * Vorschlag für den nächsten Namen: "1. Prunksitzung", "2. Prunksitzung", ...
     */
    public static function naechsterName(): string
    {
        $hoechste = static::query()->pluck('name')
            ->map(fn (string $name) => preg_match('/^(\d+)\.\s*Prunksitzung/i', $name, $m) ? (int) $m[1] : 0)
            ->max() ?? 0;

        return ($hoechste + 1).'. Prunksitzung';
    }

    public function einlassKurz(): string
    {
        return substr((string) $this->einlass, 0, 5);
    }

    public function beginnKurz(): string
    {
        return substr((string) $this->beginn, 0, 5);
    }

    /**
     * Ticketpreis der Kategorie ("normal", "aktiv" oder "frei"); unbekannte Kategorien zählen als "normal".
     */
    public function preisFuer(?string $kategorie): string
    {
        return match ($kategorie) {
            'aktiv' => (string) $this->preis_aktiv,
            'frei' => (string) $this->preis_frei,
            default => (string) $this->preis_normal,
        };
    }
}
