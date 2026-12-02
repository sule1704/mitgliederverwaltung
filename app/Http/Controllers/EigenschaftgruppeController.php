<?php

namespace App\Http\Controllers;

use App\Http\Requests\EigenschaftgruppeRequest;
use App\Models\Eigenschaftgruppe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EigenschaftgruppeController extends Controller
{
    public function index(): View
    {
        return view('eigenschaften.index', [
            'gruppen' => Eigenschaftgruppe::with(['eigenschaften' => fn ($q) => $q->withCount('mitglieder')])
                ->orderBy('bezeichnung')->get(),
        ]);
    }

    public function create(): View
    {
        return view('eigenschaften.gruppe_create');
    }

    public function store(EigenschaftgruppeRequest $request): RedirectResponse
    {
        Eigenschaftgruppe::create($request->validated() + ['name' => Str::limit(Str::slug($request->validated('bezeichnung'), '_'), 30, '')]);

        return redirect()->route('verwaltung.eigenschaftgruppen.index')->with('status', 'Gruppe wurde angelegt.');
    }

    public function edit(Eigenschaftgruppe $eigenschaftgruppe): View
    {
        return view('eigenschaften.gruppe_edit', ['gruppe' => $eigenschaftgruppe]);
    }

    public function update(EigenschaftgruppeRequest $request, Eigenschaftgruppe $eigenschaftgruppe): RedirectResponse
    {
        $eigenschaftgruppe->update($request->validated());

        return redirect()->route('verwaltung.eigenschaftgruppen.index')->with('status', 'Gruppe wurde gespeichert.');
    }

    public function destroy(Eigenschaftgruppe $eigenschaftgruppe): RedirectResponse
    {
        if ($eigenschaftgruppe->eigenschaften()->exists()) {
            return back()->withErrors(['delete' => 'Die Gruppe enthält noch Eigenschaften und kann nicht gelöscht werden.']);
        }

        $eigenschaftgruppe->delete();

        return redirect()->route('verwaltung.eigenschaftgruppen.index')->with('status', 'Gruppe wurde gelöscht.');
    }
}
