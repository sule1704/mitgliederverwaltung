<?php

namespace Database\Seeders;

use App\Models\Adresstyp;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Safe to run repeatedly: an existing admin keeps its (changed) password.
     */
    public function run(): void
    {
        foreach ([
            1 => ['Mitglied', 'Mitglieder', 1],
            2 => ['Spender/in', 'Spender/innen', 2],
            3 => ['Lieferant', 'Lieferanten', null],
            4 => ['Verein', 'Vereine', null],
        ] as $id => [$bezeichnung, $plural, $jvereinId]) {
            Adresstyp::firstOrCreate(
                ['id' => $id],
                ['bezeichnung' => $bezeichnung, 'bezeichnung_plural' => $plural, 'jverein_id' => $jvereinId],
            );
        }

        $role = Role::firstOrCreate(
            ['name' => Role::ADMINISTRATOR],
            ['description' => 'Voller Zugriff auf die Verwaltung'],
        );

        Role::firstOrCreate(
            ['name' => Role::KASSIERER],
            ['description' => 'Darf Bestellungen stornieren'],
        );

        // Default login admin/admin: change the password after the first login!
        $admin = User::firstOrCreate(
            ['name' => 'admin'],
            ['email' => 'admin@example.com', 'password' => 'admin'],
        );

        $admin->roles()->syncWithoutDetaching([$role->id]);
    }
}
