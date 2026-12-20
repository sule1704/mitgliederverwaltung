<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\WarenkorbService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('verwaltung.users.index', [
            'users' => User::with('roles')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('verwaltung.users.create', ['roles' => Role::orderBy('name')->get()]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = User::create($request->safe()->only(['name', 'email', 'password']) + ['must_change_password' => true]);
        $user->roles()->sync($request->validated('roles', []));

        return redirect()->route('verwaltung.users.index')->with('status', 'Benutzer wurde angelegt.');
    }

    public function edit(User $user): View
    {
        return view('verwaltung.users.edit', [
            'user' => $user->load('roles'),
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $roleIds = collect($request->validated('roles', []))->map(fn ($id) => (int) $id);
        $administratorId = Role::where('key', Role::KEY_ADMINISTRATOR)->value('id');

        if ($user->isLastAdministrator() && ! $roleIds->contains($administratorId)) {
            return back()->withInput()->withErrors([
                'roles' => 'Dem letzten Administrator kann die Rolle nicht entzogen werden.',
            ]);
        }

        $user->update($request->safe()->only(['name', 'email']));
        if ($request->filled('password')) {
            $user->resetPassword($request->validated('password'));
        }
        $user->roles()->sync($roleIds->all());

        return redirect()->route('verwaltung.users.index')->with('status', 'Benutzer wurde gespeichert.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $request->validate(['password' => ['required', 'string', 'min:8']], [], ['password' => 'Passwort']);

        $user->resetPassword($request->string('password')->toString());

        return redirect()->route('verwaltung.users.index')->with('status', "Passwort von {$user->name} wurde gesetzt.");
    }

    /**
     * Schaltet "Passwort neu setzen" bzw. "Passwort nicht änderbar" um. Beide Merkmale schließen sich aus:
     * Ein Konto mit gesperrter Passwortänderung kann keinen Pflichtwechsel erfüllen.
     */
    public function toggleFlag(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'flag' => ['required', 'in:must_change_password,password_locked'],
            'value' => ['required', 'boolean'],
        ]);

        if ($user->is($request->user())) {
            return back()->withErrors(['flag' => 'Die Passwort-Einstellungen des eigenen Kontos kannst du hier nicht ändern.']);
        }

        $on = (bool) $data['value'];
        $attributes = [$data['flag'] => $on];
        if ($on) {
            $attributes[$data['flag'] === 'must_change_password' ? 'password_locked' : 'must_change_password'] = false;
        }
        $user->update($attributes);

        return redirect()->route('verwaltung.users.index');
    }

    public function destroy(Request $request, User $user, WarenkorbService $warenkorb): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['delete' => 'Du kannst dich nicht selbst löschen.']);
        }

        if ($user->isLastAdministrator()) {
            return back()->withErrors(['delete' => 'Der letzte Administrator kann nicht gelöscht werden.']);
        }

        // Plätze im Warenkorb des Benutzers würden sonst für immer als verkauft blockiert bleiben.
        $warenkorb->leeren((int) $user->id);

        $user->delete();

        return redirect()->route('verwaltung.users.index')->with('status', 'Benutzer wurde gelöscht.');
    }
}
