<?php

namespace App\Models;

use Database\Factories\EigenschaftFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['eigenschaftgruppe_id', 'bezeichnung', 'name'])]
class Eigenschaft extends Model
{
    /** @use HasFactory<EigenschaftFactory> */
    use HasFactory;

    protected $table = 'eigenschaften';

    /**
     * @return BelongsTo<Eigenschaftgruppe, $this>
     */
    public function gruppe(): BelongsTo
    {
        return $this->belongsTo(Eigenschaftgruppe::class, 'eigenschaftgruppe_id');
    }

    /**
     * @return BelongsToMany<Mitglied, $this>
     */
    public function mitglieder(): BelongsToMany
    {
        return $this->belongsToMany(Mitglied::class, 'eigenschaft_mitglied');
    }
}
