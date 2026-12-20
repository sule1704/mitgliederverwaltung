<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->jobTitle(),
            'description' => fake()->sentence(),
        ];
    }

    public function administrator(): static
    {
        return $this->state(fn () => ['key' => Role::KEY_ADMINISTRATOR, 'name' => Role::ADMINISTRATOR, 'description' => 'Voller Zugriff auf die Verwaltung']);
    }

    public function kassierer(): static
    {
        return $this->state(fn () => ['key' => Role::KEY_KASSIERER, 'name' => Role::KASSIERER, 'description' => 'Darf Bestellungen stornieren']);
    }

    public function vorstand(): static
    {
        return $this->state(fn () => ['key' => Role::KEY_VORSTAND, 'name' => Role::VORSTAND, 'description' => 'Mitglied des Vorstands']);
    }

    public function gremium(): static
    {
        return $this->state(fn () => ['key' => Role::KEY_GREMIUM, 'name' => Role::GREMIUM, 'description' => 'Mitglied des Gremiums']);
    }
}
