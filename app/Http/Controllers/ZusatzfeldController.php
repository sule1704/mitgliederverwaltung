<?php

namespace App\Http\Controllers;

use App\Http\Requests\ZusatzfeldRequest;
use App\Models\Zusatzfeld;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ZusatzfeldController extends Controller
{
    public function index(): View
    {
        return view('zusatzfelder.index', [
            'zusatzfelder' => Zusatzfeld::withCount('werte')->orderBy('label')->get(),
        ]);
    }

    public function create(): View
    {
        return view('zusatzfelder.create', ['zusatzfeld' => new Zusatzfeld(['datentyp' => 1, 'laenge' => 0])]);
    }

    public function store(ZusatzfeldRequest $request): RedirectResponse
    {
        Zusatzfeld::create($request->validated() + ['laenge' => 0]);

        return redirect()->route('verwaltung.zusatzfelder.index')->with('status', 'Zusatzfeld wurde angelegt.');
    }

    public function edit(Zusatzfeld $zusatzfeld): View
    {
        return view('zusatzfelder.edit', ['zusatzfeld' => $zusatzfeld->loadCount('werte')]);
    }

    public function update(ZusatzfeldRequest $request, Zusatzfeld $zusatzfeld): RedirectResponse
    {
        if ((int) $request->validated('datentyp') !== $zusatzfeld->datentyp && $zusatzfeld->werte()->exists()) {
            return back()->withInput()->withErrors([
                'datentyp' => 'Der Datentyp kann nicht geändert werden, solange Werte gespeichert sind.',
            ]);
        }

        $zusatzfeld->update($request->validated() + ['laenge' => 0]);

        return redirect()->route('verwaltung.zusatzfelder.index')->with('status', 'Zusatzfeld wurde gespeichert.');
    }

    public function destroy(Zusatzfeld $zusatzfeld): RedirectResponse
    {
        $zusatzfeld->delete();

        return redirect()->route('verwaltung.zusatzfelder.index')->with('status', 'Zusatzfeld und seine Werte wurden gelöscht.');
    }
}
