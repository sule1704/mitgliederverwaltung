<?php

namespace App\Models;

use Database\Factories\BestellungMitgliedFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ein Mitglied, das einer (unbezahlten) Bestellung zugeordnet ist. Mitglieder liegen in der Hauptdatenbank,
 * die Bestellungen in der Veranstaltungsdatenbank: Es gibt daher keinen Fremdschlüssel auf das Mitglied.
 */
#[Fillable(['bestellung_id', 'mitglied_id'])]
class BestellungMitglied extends Model
{
    /** @use HasFactory<BestellungMitgliedFactory> */
    use HasFactory;

    protected $connection = 'veranstaltungen';

    protected $table = 'bestellung_mitglieder';

    /**
     * @return BelongsTo<Bestellung, $this>
     */
    public function bestellung(): BelongsTo
    {
        return $this->belongsTo(Bestellung::class);
    }
}
