<?php

namespace App\Models;

use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'description'])]
class Role extends Model
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    public const ADMINISTRATOR = 'Administrator';

    /** Darf zusammen mit dem Administrator Bestellungen stornieren. */
    public const KASSIERER = 'Kassierer';

    /**
     * Rollen, an deren Namen Rechte hängen: Sie lassen sich weder umbenennen noch löschen.
     *
     * @var array<int, string>
     */
    public const GESCHUETZT = [self::ADMINISTRATOR, self::KASSIERER];

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function isAdministrator(): bool
    {
        return $this->name === self::ADMINISTRATOR;
    }

    public function istGeschuetzt(): bool
    {
        return in_array($this->name, self::GESCHUETZT, true);
    }
}
