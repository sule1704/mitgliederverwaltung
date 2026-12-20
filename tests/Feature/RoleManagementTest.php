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

    public function test_administrator_role_cannot_be_deleted(): void
    {
        $admin = $this->administrator();
        $role = Role::where('key', Role::KEY_ADMINISTRATOR)->firstOrFail();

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

        $this->assertDatabaseHas('roles', ['key' => Role::KEY_KASSIERER, 'name' => Role::KASSIERER]);
        $this->seed(); // wiederholbar
        $this->assertSame(1, Role::where('key', Role::KEY_KASSIERER)->count());

        Role::where('key', Role::KEY_KASSIERER)->update(['name' => 'Kasse']);
        $this->seed(); // umbenannte Systemrolle wird nicht doppelt angelegt
        $this->assertSame(1, Role::where('key', Role::KEY_KASSIERER)->count());
    }

    public function test_cashier_role_cannot_be_deleted_like_the_administrator_role(): void
    {
        $admin = $this->administrator();
        $role = Role::factory()->kassierer()->create();

        $this->actingAs($admin)->delete(route('verwaltung.roles.destroy', $role))->assertSessionHasErrors('delete');

        $this->assertModelExists($role);
    }

    public function test_system_roles_can_be_renamed_and_keep_their_rights(): void
    {
        $admin = $this->administrator();
        $adminRole = Role::where('key', Role::KEY_ADMINISTRATOR)->firstOrFail();
        $kassierer = $this->kassierer();
        $kassiererRole = Role::where('key', Role::KEY_KASSIERER)->firstOrFail();

        $this->actingAs($admin)
            ->put(route('verwaltung.roles.update', $adminRole), ['name' => 'Chef', 'description' => 'x'])
            ->assertSessionHasNoErrors();
        $this->put(route('verwaltung.roles.update', $kassiererRole), ['name' => 'Kasse', 'description' => 'y'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Chef', $adminRole->fresh()->name);
        $this->assertSame(Role::KEY_ADMINISTRATOR, $adminRole->fresh()->key);
        $this->assertTrue($admin->fresh()->isAdministrator());
        $this->assertTrue($kassierer->fresh()->canCancelOrders());
        $this->get(route('verwaltung.roles.index'))->assertOk()->assertSee('Chef')->assertSee('System');
    }

    public function test_a_custom_role_named_like_a_system_role_grants_no_rights(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::factory()->create(['name' => 'Administrator']));

        $this->assertFalse($user->isAdministrator());
        $this->actingAs($user)->get(route('verwaltung.users.index'))->assertForbidden();
    }

    public function test_the_role_key_cannot_be_set_through_the_form(): void
    {
        $this->actingAs($this->administrator())
            ->post(route('verwaltung.roles.store'), ['name' => 'Eigene', 'key' => Role::KEY_ADMINISTRATOR]);

        $this->assertNull(Role::where('name', 'Eigene')->firstOrFail()->key);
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

    public function test_the_seeder_creates_the_board_and_committee_system_roles(): void
    {
        $this->seed();

        $this->assertDatabaseHas('roles', ['key' => Role::KEY_VORSTAND, 'name' => 'Vorstand']);
        $this->assertDatabaseHas('roles', ['key' => Role::KEY_GREMIUM, 'name' => 'Gremium']);

        $vorstand = Role::where('key', Role::KEY_VORSTAND)->firstOrFail();
        $this->actingAs($this->administrator())->delete(route('verwaltung.roles.destroy', $vorstand))->assertSessionHasErrors('delete');
        $this->put(route('verwaltung.roles.update', $vorstand), ['name' => 'Präsidium'])->assertSessionHasNoErrors();
        $this->seed();
        $this->assertSame(1, Role::where('key', Role::KEY_VORSTAND)->count());
        $this->assertSame(0, Role::where('name', 'Vorstand')->count());
    }

    public function test_seeding_adopts_an_existing_role_with_the_same_name_and_keeps_its_users(): void
    {
        $vorhanden = Role::factory()->create(['name' => 'Vorstand']);
        $user = User::factory()->create();
        $user->roles()->attach($vorhanden);

        $this->seed();

        $this->assertSame(Role::KEY_VORSTAND, $vorhanden->fresh()->key);
        $this->assertSame(1, Role::where('name', 'Vorstand')->count());
        $this->assertTrue($user->fresh()->roles->contains($vorhanden));
    }
}
