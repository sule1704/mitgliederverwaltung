<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('verwaltung.roles.index', [
            'roles' => Role::withCount('users')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('verwaltung.roles.create');
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        Role::create($request->validated());

        return redirect()->route('verwaltung.roles.index')->with('status', 'Rolle wurde angelegt.');
    }

    public function edit(Role $role): View
    {
        return view('verwaltung.roles.edit', ['role' => $role]);
    }

    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        if ($role->istGeschuetzt() && $request->validated('name') !== $role->name) {
            return back()->withInput()->withErrors([
                'name' => 'Die Rolle "'.$role->name.'" kann nicht umbenannt werden.',
            ]);
        }

        $role->update($request->validated());

        return redirect()->route('verwaltung.roles.index')->with('status', 'Rolle wurde gespeichert.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->istGeschuetzt()) {
            return back()->withErrors(['delete' => 'Die Rolle "'.$role->name.'" kann nicht gelöscht werden.']);
        }

        $role->delete();

        return redirect()->route('verwaltung.roles.index')->with('status', 'Rolle wurde gelöscht.');
    }
}
