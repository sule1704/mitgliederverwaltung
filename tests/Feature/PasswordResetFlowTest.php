<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordResetFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_with_pending_password_is_redirected_to_the_password_page(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);

        $this->actingAs($user)->get(route('home'))->assertRedirect(route('account.password.edit'));
        $this->actingAs($user)->get(route('mitglieder.index'))->assertRedirect(route('account.password.edit'));
        $this->actingAs($user)->get(route('account.password.edit'))->assertOk()->assertSee('persönliches Passwort')->assertDontSee('Aktuelles Passwort');
    }

    public function test_forced_change_needs_no_current_password_and_clears_the_flag(): void
    {
        $user = User::factory()->create(['password' => 'temporary-1', 'must_change_password' => true]);

        $this->actingAs($user)
            ->put(route('account.password.update'), ['password' => 'personal-pass-1', 'password_confirmation' => 'personal-pass-1'])
            ->assertRedirect(route('home'))
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Hash::check('personal-pass-1', $user->password));
        $this->actingAs($user)->get(route('home'))->assertOk();
    }

    public function test_forced_change_must_differ_from_the_temporary_password(): void
    {
        $user = User::factory()->create(['password' => 'temporary-1', 'must_change_password' => true]);

        $this->actingAs($user)
            ->put(route('account.password.update'), ['password' => 'temporary-1', 'password_confirmation' => 'temporary-1'])
            ->assertSessionHasErrors('password');

        $this->assertTrue($user->fresh()->must_change_password);
    }

    public function test_pending_user_can_still_log_out(): void
    {
        $this->actingAs(User::factory()->create(['must_change_password' => true]))->post(route('logout'))->assertRedirect(route('login'));
    }

    public function test_locked_user_cannot_open_or_use_the_password_page_and_is_not_forced(): void
    {
        $user = User::factory()->create(['password_locked' => true, 'must_change_password' => true]);

        $this->actingAs($user)->get(route('home'))->assertOk()->assertDontSee('Passwort ändern');
        $this->actingAs($user)->get(route('account.password.edit'))->assertForbidden();
        $this->actingAs($user)
            ->put(route('account.password.update'), ['password' => 'personal-pass-1', 'password_confirmation' => 'personal-pass-1'])
            ->assertForbidden();
    }

    public function test_administrator_resets_a_password_and_the_user_must_change_it(): void
    {
        $user = User::factory()->create(['must_change_password' => false]);

        $this->actingAs($this->administrator())
            ->post(route('verwaltung.users.password.reset', $user), ['password' => 'reset-pass-1'])
            ->assertRedirect(route('verwaltung.users.index'))
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertTrue(Hash::check('reset-pass-1', $user->password));
        $this->assertTrue($user->must_change_password);
    }

    public function test_reset_for_a_locked_user_does_not_force_a_change(): void
    {
        $user = User::factory()->create(['password_locked' => true]);

        $this->actingAs($this->administrator())->post(route('verwaltung.users.password.reset', $user), ['password' => 'reset-pass-1']);

        $this->assertFalse($user->fresh()->must_change_password);
    }

    public function test_reset_requires_a_valid_password_and_administrator_rights(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->administrator())->post(route('verwaltung.users.password.reset', $user), ['password' => 'kurz'])->assertSessionHasErrors('password');
        $this->actingAs(User::factory()->create())->post(route('verwaltung.users.password.reset', $user), ['password' => 'reset-pass-1'])->assertForbidden();
    }

    public function test_new_users_must_change_their_password(): void
    {
        $this->actingAs($this->administrator())->post(route('verwaltung.users.store'), [
            'name' => 'neu', 'email' => 'neu@example.org', 'password' => 'initial-pass-1', 'password_confirmation' => 'initial-pass-1',
        ])->assertRedirect(route('verwaltung.users.index'));

        $this->assertTrue(User::where('name', 'neu')->firstOrFail()->must_change_password);
    }

    public function test_flags_exclude_each_other_and_cannot_be_changed_for_oneself(): void
    {
        $admin = $this->administrator();
        $user = User::factory()->create();

        $this->actingAs($admin)->post(route('verwaltung.users.flag', $user), ['flag' => 'must_change_password', 'value' => 1]);
        $this->assertTrue($user->fresh()->must_change_password);

        $this->actingAs($admin)->post(route('verwaltung.users.flag', $user), ['flag' => 'password_locked', 'value' => 1]);
        $user->refresh();
        $this->assertTrue($user->password_locked);
        $this->assertFalse($user->must_change_password);

        $this->actingAs($admin)->post(route('verwaltung.users.flag', $admin), ['flag' => 'password_locked', 'value' => 1])->assertSessionHasErrors('flag');
        $this->assertFalse($admin->fresh()->password_locked);
    }

    public function test_the_user_list_shows_the_password_status(): void
    {
        User::factory()->create(['name' => 'aktiver']);
        User::factory()->create(['name' => 'wartender', 'must_change_password' => true]);
        User::factory()->create(['name' => 'gesperrter', 'password_locked' => true]);

        $this->actingAs($this->administrator())->get(route('verwaltung.users.index'))
            ->assertOk()
            ->assertSee('Aktiv')
            ->assertSee('Passwort ausstehend')
            ->assertSee('Passwort gesperrt')
            ->assertSee('noch kein persönliches Passwort');
    }
}
