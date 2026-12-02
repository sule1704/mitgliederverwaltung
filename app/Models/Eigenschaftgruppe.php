<?php

namespace App\Models;

use Database\Factories\EigenschaftgruppeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['bezeichnung', 'name', 'pflicht', 'max1'])]
class Eigenschaftgruppe extends Model
{
    /** @use HasFactory<EigenschaftgruppeFactory> */
    use HasFactory;

    protected $table = 'eigenschaftgruppen';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['pflicht' => 'boolean', 'max1' => 'boolean'];
    }

    /**
     * @return HasMany<Eigenschaft, $this>
     */
    public function eigenschaften(): HasMany
    {
        return $this->hasMany(Eigenschaft::class)->orderBy('bezeichnung');
    }
}
