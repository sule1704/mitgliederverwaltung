<?php

namespace App\Models;

use Database\Factories\ZusatzfeldWertFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['mitglied_id', 'zusatzfeld_id', 'feld', 'felddatum', 'feldganzzahl', 'feldwaehrung', 'feldjanein'])]
class ZusatzfeldWert extends Model
{
    /** @use HasFactory<ZusatzfeldWertFactory> */
    use HasFactory;

    protected $table = 'zusatzfeld_werte';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['felddatum' => 'date', 'feldwaehrung' => 'decimal:2', 'feldjanein' => 'boolean'];
    }

    /**
     * @return BelongsTo<Mitglied, $this>
     */
    public function mitglied(): BelongsTo
    {
        return $this->belongsTo(Mitglied::class);
    }

    /**
     * @return BelongsTo<Zusatzfeld, $this>
     */
    public function zusatzfeld(): BelongsTo
    {
        return $this->belongsTo(Zusatzfeld::class);
    }
}
