<?php

namespace App\Models;

use Database\Factories\PrunksitzungLogoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['prunksitzung_id', 'dateiname', 'mime', 'breite', 'hoehe', 'groesse', 'daten'])]
class PrunksitzungLogo extends Model
{
    /** @use HasFactory<PrunksitzungLogoFactory> */
    use HasFactory;

    protected $connection = 'veranstaltungen';

    protected $table = 'prunksitzung_logos';

    /**
     * @return BelongsTo<Prunksitzung, $this>
     */
    public function prunksitzung(): BelongsTo
    {
        return $this->belongsTo(Prunksitzung::class);
    }

    /**
     * Die Bilddaten (PNG oder JPEG), z. B. für den späteren Ticketdruck.
     */
    public function binaer(): string
    {
        return (string) base64_decode((string) $this->daten, true);
    }

    /**
     * Das Logo als data-URI, z. B. zum Einbetten in ein gedrucktes Ticket.
     */
    public function dataUri(): string
    {
        return 'data:'.$this->mime.';base64,'.$this->daten;
    }

    public function groesseLesbar(): string
    {
        return $this->groesse >= 1024 * 1024
            ? number_format($this->groesse / 1024 / 1024, 1, ',', '.').' MB'
            : number_format(max(1, $this->groesse / 1024), 0, ',', '.').' KB';
    }
}
