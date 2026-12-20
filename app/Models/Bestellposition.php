<?php

namespace App\Models;

use Database\Factories\BestellpositionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['bestellung_id', 'prunksitzung_id', 'veranstaltung', 'anzahl', 'summe', 'plaetze', 'kategorien'])]
class Bestellposition extends Model
{
    /** @use HasFactory<BestellpositionFactory> */
    use HasFactory;

    protected $connection = 'veranstaltungen';

    protected $table = 'bestellpositionen';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['summe' => 'decimal:2', 'kategorien' => 'array'];
    }

    /**
     * @return BelongsTo<Prunksitzung, $this>
     */
    public function prunksitzung(): BelongsTo
    {
        return $this->belongsTo(Prunksitzung::class);
    }

    /**
     * @return BelongsTo<Bestellung, $this>
     */
    public function bestellung(): BelongsTo
    {
        return $this->belongsTo(Bestellung::class);
    }
}
