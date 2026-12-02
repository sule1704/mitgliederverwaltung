<?php

namespace App\Models;

use Database\Factories\BeitragsgruppeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['bezeichnung', 'betrag', 'beitragsart', 'notiz'])]
class Beitragsgruppe extends Model
{
    /** @use HasFactory<BeitragsgruppeFactory> */
    use HasFactory;

    protected $table = 'beitragsgruppen';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['betrag' => 'decimal:2'];
    }

    /**
     * @return HasMany<Mitglied, $this>
     */
    public function mitglieder(): HasMany
    {
        return $this->hasMany(Mitglied::class);
    }
}
