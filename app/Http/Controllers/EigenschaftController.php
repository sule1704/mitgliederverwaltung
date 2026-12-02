<?php

namespace App\Http\Controllers;

use App\Http\Requests\EigenschaftRequest;
use App\Models\Eigenschaft;
use App\Models\Eigenschaftgruppe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EigenschaftController extends Controller
{
    public function create(Request $request): View
    {
        return view('eigenschaften.create', [
            'eigenschaft' => new Eigenschaft(['eigenschaftgruppe_id' => $request->query('gruppe')]),
            'gruppen' => Eigenschaftgruppe::orderBy('bezeichnung')->get(),
        ]);
    }

    public function store(EigenschaftRequest $request): RedirectResponse
    {
        Eigenschaft::create($request->validated() + ['name' => Str::limit(Str::slug($request->validated('bezeichnung'), '_'), 30, '')]);

        return redirect()->route('verwaltung.eigenschaftgruppen.index')->with('status', 'Eigenschaft wurde angelegt.');
    }

    public function edit(Eigenschaft $eigenschaft): View
    {
        return view('eigenschaften.edit', [
            'eigenschaft' => $eigenschaft->loadCount('mitglieder'),
            'gruppen' => Eigenschaftgruppe::orderBy('bezeichnung')->get(),
        ]);
    }

    public function update(EigenschaftRequest $request, Eigenschaft $eigenschaft): RedirectResponse
    {
        $eigenschaft->update($request->validated());

        return redirect()->route('verwaltung.eigenschaftgruppen.index')->with('status', 'Eigenschaft wurde gespeichert.');
    }

    public function destroy(Eigenschaft $eigenschaft): RedirectResponse
    {
        $eigenschaft->delete();

        return redirect()->route('verwaltung.eigenschaftgruppen.index')->with('status', 'Eigenschaft wurde gelöscht.');
    }
}
