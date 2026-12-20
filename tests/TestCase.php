<?php

namespace Tests;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Die zweite Datenbank (Veranstaltungen) wird wie die Standard-Datenbank pro Test zurückgerollt.
     *
     * @var array<int, string|null>
     */
    protected array $connectionsToTransact = [null, 'veranstaltungen'];

    //

    protected function administrator(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::firstOrCreate(['key' => Role::KEY_ADMINISTRATOR], ['name' => Role::ADMINISTRATOR]));

        return $user;
    }

    protected function kassierer(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::firstOrCreate(['key' => Role::KEY_KASSIERER], ['name' => Role::KASSIERER]));

        return $user;
    }

    protected function vorstand(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::systemrolle(Role::KEY_VORSTAND));

        return $user;
    }

    protected function gremium(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::systemrolle(Role::KEY_GREMIUM));

        return $user;
    }
}
