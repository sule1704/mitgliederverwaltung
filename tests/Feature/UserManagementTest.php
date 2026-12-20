<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_administrators_get_403(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('verwaltung.users.index'))
            ->assertForbidden();
    }

    public function test_verwaltung_menu_is_only_visible_for_administrators(): void
    {
        $this->actingAs(User::factory()->create())->get(route('home'))->assertDontSee('Verwaltung');
        $this->actingAs($this->administrator())->get(route('home'))->assertSee('Verwaltung');
    }

    public function test_administrator_can_create_a_user_with_roles(): void
    {
        $role = Role::factory()->create();

        $this->actingAs($this->administrator())
            ->post(route('verwaltung.users.store'), [
                'name' => 'anna',
                'email' => 'anna@example.com',
                'password' => 'secret-pass-1',
                'password_confirmation' => 'secret-pass-1',
                'roles' => [$role->id],
            ])
            ->assertRedirect(route('verwaltung.users.index'));

        $anna = User::where('name', 'anna')->firstOrFail();
        $this->assertTrue($anna->roles->contains($role));
    }

    public function test_administrator_can_update_a_user_and_keep_the_password(): void
    {
        $target = User::factory()->create(['password' => 'old-password']);
        $oldHash = $target->password;
        $role = Role::factory()->create();

        $this->actingAs($this->administrator())
            ->put(route('verwaltung.users.update', $target), [
                'name' => 'renamed',
                'email' => $target->email,
                'password' => '',
                'roles' => [$role->id],
            ])
            ->assertRedirect(route('verwaltung.users.index'));

        $target->refresh();
        $this->assertSame('renamed', $target->name);
        $this->assertSame($oldHash, $target->password);
        $this->assertTrue($target->roles->contains($role));
    }

    public function test_administrator_can_delete_another_user(): void
    {
        $target = User::factory()->create();

        $this->actingAs($this->administrator())
            ->delete(route('verwaltung.users.destroy', $target))
            ->assertRedirect(route('verwaltung.users.index'));

        $this->assertModelMissing($target);
    }

    public function test_administrator_cannot_delete_themselves(): void
    {
        $admin = $this->administrator();

        $this->actingAs($admin)
            ->delete(route('verwaltung.users.destroy', $admin))
            ->assertSessionHasErrors('delete');

        $this->assertModelExists($admin);
    }

    public function test_last_administrator_cannot_lose_the_role(): void
    {
        $admin = $this->administrator();

        $this->actingAs($admin)
            ->put(route('verwaltung.users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'roles' => [],
            ])
            ->assertSessionHasErrors('roles');

        $this->assertTrue($admin->isAdministrator());
    }

    public function test_last_administrator_cannot_be_deleted_by_another_administrator(): void
    {
        $admin = $this->administrator();
        $other = User::factory()->create();
        $other->roles()->attach(Role::where('key', Role::KEY_ADMINISTRATOR)->first());

        $this->actingAs($admin)->delete(route('verwaltung.users.destroy', $other))->assertRedirect();
        $this->assertModelMissing($other);

        $this->assertTrue($admin->isLastAdministrator());
    }

    public function test_user_validation_rejects_duplicates(): void
    {
        $admin = $this->administrator();

        $this->actingAs($admin)
            ->post(route('verwaltung.users.store'), [
                'name' => $admin->name,
                'email' => $admin->email,
                'password' => 'secret-pass-1',
                'password_confirmation' => 'secret-pass-1',
            ])
            ->assertSessionHasErrors(['name', 'email']);
    }
}
