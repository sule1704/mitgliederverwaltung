<?php

namespace App\Models;

use Database\Factories\SitzplatzFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['prunksitzung_id', 'tisch', 'platz', 'zusatz', 'status', 'kategorie', 'externe_id', 'warenkorb_user_id', 'status_vor_warenkorb', 'bestellung_id'])]
class Sitzplatz extends Model
{
    /** @use HasFactory<SitzplatzFactory> */
    use HasFactory;

    /**
     * Status, die in der Oberfläche gesetzt werden können (Import kann weitere liefern).
     *
     * @var array<string, string>
     */
    public const STATUS = [
        'frei' => 'Frei',
        'reserviert' => 'Reserviert',
        'verkauft' => 'Verkauft',
        'gesperrt' => 'Gesperrt',
        self::AUS => 'Aus (nur Zusatzplätze)',
    ];

    public const VERKAUFT = 'verkauft';

    /**
     * Feste Kategorien (Preise stehen an der Veranstaltung).
     *
     * @var array<string, string>
     */
    public const KATEGORIEN = [
        'normal' => 'Normal',
        'aktiv' => 'Aktiv',
        'frei' => 'Frei',
    ];

    public const STANDARD_KATEGORIE = 'normal';

    /** Status eines ausgeschalteten Zusatzplatzes (rot). */
    public const AUS = 'aus';

    protected $connection = 'veranstaltungen';

    protected $table = 'sitzplaetze';

    /**
     * @return BelongsTo<Prunksitzung, $this>
     */
    public function prunksitzung(): BelongsTo
    {
        return $this->belongsTo(Prunksitzung::class);
    }

    public function istZusatzplatz(): bool
    {
        return $this->zusatz !== '' && $this->zusatz !== null;
    }

    public function istAus(): bool
    {
        return $this->status === self::AUS;
    }

    /**
     * Anzeigename, z. B. "17" oder "17A" für einen Zusatzplatz.
     */
    public function bezeichnung(): string
    {
        return $this->platz.($this->istZusatzplatz() ? 'A' : '');
    }

    public function imWarenkorb(): bool
    {
        return $this->warenkorb_user_id !== null;
    }

    /**
     * Lange Bezeichnung für Listen, z. B. "Tisch 1, Platz 17A".
     */
    public function langeBezeichnung(): string
    {
        return "Tisch {$this->tisch}, Platz {$this->bezeichnung()}";
    }
}
