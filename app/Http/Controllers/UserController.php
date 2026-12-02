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
        $user = User::create($request->safe()->only(['name', 'email', 'password']));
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
        $administratorId = Role::where('name', Role::ADMINISTRATOR)->value('id');

        if ($user->isLastAdministrator() && ! $roleIds->contains($administratorId)) {
            return back()->withInput()->withErrors([
                'roles' => 'Dem letzten Administrator kann die Rolle nicht entzogen werden.',
            ]);
        }

        $data = $request->safe()->only(['name', 'email']);
        if ($request->filled('password')) {
            $data['password'] = $request->validated('password');
        }

        $user->update($data);
        $user->roles()->sync($roleIds->all());

        return redirect()->route('verwaltung.users.index')->with('status', 'Benutzer wurde gespeichert.');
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
