<?php

namespace App\Http\Controllers;

use App\Http\Requests\BeitragsgruppeRequest;
use App\Models\Beitragsgruppe;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BeitragsgruppeController extends Controller
{
    public function index(): View
    {
        return view('beitragsgruppen.index', [
            'beitragsgruppen' => Beitragsgruppe::withCount('mitglieder')->orderBy('bezeichnung')->get(),
        ]);
    }

    public function create(): View
    {
        return view('beitragsgruppen.create');
    }

    public function store(BeitragsgruppeRequest $request): RedirectResponse
    {
        Beitragsgruppe::create($request->validated());

        return redirect()->route('verwaltung.beitragsgruppen.index')->with('status', 'Beitragsgruppe wurde angelegt.');
    }

    public function edit(Beitragsgruppe $beitragsgruppe): View
    {
        return view('beitragsgruppen.edit', ['beitragsgruppe' => $beitragsgruppe]);
    }

    public function update(BeitragsgruppeRequest $request, Beitragsgruppe $beitragsgruppe): RedirectResponse
    {
        $beitragsgruppe->update($request->validated());

        return redirect()->route('verwaltung.beitragsgruppen.index')->with('status', 'Beitragsgruppe wurde gespeichert.');
    }

    public function destroy(Beitragsgruppe $beitragsgruppe): RedirectResponse
    {
        if ($beitragsgruppe->mitglieder()->exists()) {
            return back()->withErrors(['delete' => 'Die Beitragsgruppe ist noch Mitgliedern zugeordnet und kann nicht gelöscht werden.']);
        }

        $beitragsgruppe->delete();

        return redirect()->route('verwaltung.beitragsgruppen.index')->with('status', 'Beitragsgruppe wurde gelöscht.');
    }
}
