<?php

namespace App\Models;

use Database\Factories\ZusatzfeldFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'label', 'datentyp', 'laenge'])]
class Zusatzfeld extends Model
{
    /** @use HasFactory<ZusatzfeldFactory> */
    use HasFactory;

    protected $table = 'zusatzfelder';

    /**
     * @return HasMany<ZusatzfeldWert, $this>
     */
    public function werte(): HasMany
    {
        return $this->hasMany(ZusatzfeldWert::class);
    }
}
