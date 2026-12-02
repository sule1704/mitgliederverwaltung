<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_administrators_get_403(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('verwaltung.roles.index'))
            ->assertForbidden();
    }

    public function test_administrator_can_create_update_and_delete_a_role(): void
    {
        $admin = $this->administrator();

        $this->actingAs($admin)
            ->post(route('verwaltung.roles.store'), ['name' => 'Kassenwart', 'description' => 'Finanzen'])
            ->assertRedirect(route('verwaltung.roles.index'));

        $role = Role::where('name', 'Kassenwart')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('verwaltung.roles.update', $role), ['name' => 'Schatzmeister', 'description' => ''])
            ->assertRedirect(route('verwaltung.roles.index'));
        $this->assertSame('Schatzmeister', $role->fresh()->name);

        $this->actingAs($admin)
            ->delete(route('verwaltung.roles.destroy', $role))
            ->assertRedirect(route('verwaltung.roles.index'));
        $this->assertModelMissing($role);
    }

    public function test_role_names_must_be_unique(): void
    {
        Role::factory()->create(['name' => 'Vorstand']);

        $this->actingAs($this->administrator())
            ->post(route('verwaltung.roles.store'), ['name' => 'Vorstand'])
            ->assertSessionHasErrors('name');
    }

    public function test_administrator_role_is_protected(): void
    {
        $admin = $this->administrator();
        $role = Role::where('name', Role::ADMINISTRATOR)->firstOrFail();

        $this->actingAs($admin)
            ->put(route('verwaltung.roles.update', $role), ['name' => 'Chef'])
            ->assertSessionHasErrors('name');

        $this->actingAs($admin)
            ->delete(route('verwaltung.roles.destroy', $role))
            ->assertSessionHasErrors('delete');

        $this->assertModelExists($role);
    }

    public function test_deleting_a_role_removes_the_assignment(): void
    {
        $role = Role::factory()->create();
        $user = User::factory()->create();
        $user->roles()->attach($role);

        $this->actingAs($this->administrator())->delete(route('verwaltung.roles.destroy', $role));

        $this->assertCount(0, $user->fresh()->roles);
    }

    public function test_the_seeder_creates_the_cashier_role(): void
    {
        $this->seed();

        $this->assertDatabaseHas('roles', ['name' => Role::KASSIERER]);
        $this->seed(); // wiederholbar
        $this->assertSame(1, Role::where('name', Role::KASSIERER)->count());
    }

    public function test_cashier_role_is_protected_like_the_administrator_role(): void
    {
        $admin = $this->administrator();
        $role = Role::factory()->kassierer()->create();

        $this->actingAs($admin)
            ->put(route('verwaltung.roles.update', $role), ['name' => 'Kasse'])
            ->assertSessionHasErrors('name');
        $this->delete(route('verwaltung.roles.destroy', $role))->assertSessionHasErrors('delete');

        $this->assertSame(Role::KASSIERER, $role->fresh()->name);
        $this->get(route('verwaltung.roles.index'))
            ->assertSee('Kassierer')
            ->assertDontSee('Rolle Kassierer wirklich löschen');
    }

    public function test_protected_roles_can_still_change_their_description(): void
    {
        $role = Role::factory()->kassierer()->create();

        $this->actingAs($this->administrator())
            ->put(route('verwaltung.roles.update', $role), ['name' => Role::KASSIERER, 'description' => 'Kasse am Eingang'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Kasse am Eingang', $role->fresh()->description);
    }

    public function test_the_cashier_role_can_be_assigned_to_a_user(): void
    {
        $role = Role::factory()->kassierer()->create();
        $user = User::factory()->create();

        $this->actingAs($this->administrator())
            ->get(route('verwaltung.users.edit', $user))
            ->assertSee('Kassierer');

        $this->put(route('verwaltung.users.update', $user), ['name' => $user->name, 'email' => $user->email, 'roles' => [$role->id]])
            ->assertSessionHasNoErrors();

        $this->assertTrue($user->fresh()->canCancelOrders());
    }
}
