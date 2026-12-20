<?php

namespace App\Models;

use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['key', 'name', 'description'])]
class Role extends Model
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    /** Fester Schlüssel der Systemrolle Administrator; Rechte hängen am Schlüssel, nicht am Namen. */
    public const KEY_ADMINISTRATOR = 'administrator';

    /** Fester Schlüssel der Systemrolle Kassierer: darf zusammen mit dem Administrator Bestellungen stornieren. */
    public const KEY_KASSIERER = 'kassierer';

    /** Fester Schlüssel der Systemrolle Vorstand (derzeit ohne eigene Rechte). */
    public const KEY_VORSTAND = 'vorstand';

    /** Fester Schlüssel der Systemrolle Gremium (derzeit ohne eigene Rechte). */
    public const KEY_GREMIUM = 'gremium';

    /** Vorgegebene Anzeigenamen der Systemrollen (frei änderbar). */
    public const ADMINISTRATOR = 'Administrator';

    public const KASSIERER = 'Kassierer';

    public const VORSTAND = 'Vorstand';

    public const GREMIUM = 'Gremium';

    /**
     * Alle Systemrollen: Schlüssel => [vorgegebener Name, Beschreibung].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const SYSTEMROLLEN = [
        self::KEY_ADMINISTRATOR => [self::ADMINISTRATOR, 'Voller Zugriff auf die Verwaltung'],
        self::KEY_KASSIERER => [self::KASSIERER, 'Darf Bestellungen stornieren'],
        self::KEY_VORSTAND => [self::VORSTAND, 'Mitglied des Vorstands'],
        self::KEY_GREMIUM => [self::GREMIUM, 'Mitglied des Gremiums'],
    ];

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /**
     * Liefert die Systemrolle zum Schlüssel. Fehlt sie, wird eine gleichnamige eigene Rolle zur Systemrolle
     * gemacht (kein Namenskonflikt, Zuordnungen bleiben) oder die Rolle neu angelegt.
     */
    public static function systemrolle(string $key): self
    {
        [$name, $beschreibung] = self::SYSTEMROLLEN[$key];

        $rolle = self::firstWhere('key', $key);
        if ($rolle === null) {
            $rolle = self::whereNull('key')->where('name', $name)->first();
            $rolle?->update(['key' => $key]);
        }

        return $rolle ?? self::create(['key' => $key, 'name' => $name, 'description' => $beschreibung]);
    }

    public function isAdministrator(): bool
    {
        return $this->key === self::KEY_ADMINISTRATOR;
    }

    /**
     * Systemrollen (mit festem Schlüssel) lassen sich umbenennen, aber nicht löschen.
     */
    public function istSystemrolle(): bool
    {
        return $this->key !== null;
    }
}
