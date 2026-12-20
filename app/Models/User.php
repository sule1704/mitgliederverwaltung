<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'must_change_password', 'password_locked'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function isAdministrator(): bool
    {
        return $this->hasRole(Role::KEY_ADMINISTRATOR);
    }

    /**
     * Prüft eine Rolle anhand ihres festen Schlüssels (nicht des änderbaren Namens).
     */
    public function hasRole(string $key): bool
    {
        return $this->roles()->where('key', $key)->exists();
    }

    /**
     * Bestellungen stornieren dürfen nur Administratoren und Kassierer.
     */
    public function canCancelOrders(): bool
    {
        return $this->roles()->whereIn('key', [Role::KEY_ADMINISTRATOR, Role::KEY_KASSIERER])->exists();
    }

    /**
     * Muss der Benutzer beim nächsten Aufruf ein neues Passwort vergeben? Gesperrte Konten nie (Sackgasse).
     */
    public function mustChangePassword(): bool
    {
        return $this->must_change_password && ! $this->password_locked;
    }

    /**
     * Anzeigestatus für die Benutzerverwaltung.
     *
     * @return 'gesperrt'|'ausstehend'|'aktiv'
     */
    public function passwordStatus(): string
    {
        return match (true) {
            (bool) $this->password_locked => 'gesperrt',
            (bool) $this->must_change_password => 'ausstehend',
            default => 'aktiv',
        };
    }

    /**
     * Setzt ein Passwort durch die Verwaltung: Der Benutzer muss es beim nächsten Login ändern,
     * außer die Passwortänderung ist für das Konto gesperrt.
     */
    public function resetPassword(string $password): void
    {
        $this->update(['password' => $password, 'must_change_password' => ! $this->password_locked]);
    }

    /**
     * Mitglieder sehen (Liste und Export) dürfen Administrator, Vorstand und Kassierer.
     */
    public function canViewMembers(): bool
    {
        return $this->roles()->whereIn('key', [Role::KEY_ADMINISTRATOR, Role::KEY_VORSTAND, Role::KEY_KASSIERER])->exists();
    }

    /**
     * Mitglieder anlegen, ändern und löschen darf nur der Administrator.
     */
    public function canEditMembers(): bool
    {
        return $this->isAdministrator();
    }

    public function isLastAdministrator(): bool
    {
        return $this->isAdministrator()
            && ! User::whereKeyNot($this->getKey())
                ->whereHas('roles', fn ($query) => $query->where('key', Role::KEY_ADMINISTRATOR))
                ->exists();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'password_locked' => 'boolean',
        ];
    }
}
