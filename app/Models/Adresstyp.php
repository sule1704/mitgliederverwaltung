<?php

namespace App\Models;

use Database\Factories\AdresstypFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['bezeichnung', 'bezeichnung_plural', 'jverein_id'])]
class Adresstyp extends Model
{
    /** @use HasFactory<AdresstypFactory> */
    use HasFactory;

    protected $table = 'adresstypen';

    /**
     * @return HasMany<Mitglied, $this>
     */
    public function mitglieder(): HasMany
    {
        return $this->hasMany(Mitglied::class);
    }
}
