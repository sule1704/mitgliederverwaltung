@extends('layout')
@section('title', 'Bestellungen')
@section('content')
<div class="page">
  <h1>Bestellungen</h1>
  <div class="tabs">
    <a href="{{ route('bestellungen.index') }}" @class(['aktiv' => request()->routeIs('bestellungen.index')])>Bestellungen</a>
    <a href="{{ route('bestellungen.mitgliederliste') }}" @class(['aktiv' => request()->routeIs('bestellungen.mitgliederliste')])>Mitglieder in Bestellungen</a>
  </div>
  @if (session('status'))<div class="ok">{{ session('status') }}</div>@endif
  @error('storno')<div class="err">{{ $message }}</div>@enderror
  @error('status')<div class="err">{{ $message }}</div>@enderror
  @error('mitglieder')<div class="err">{{ $message }}</div>@enderror
  <p class="muted">{{ $anzahlBestellungen }} {{ $anzahlBestellungen === 1 ? 'Bestellung' : 'Bestellungen' }} · {{ $gesamtTickets }} Tickets · Umsatz {{ \App\Support\Geld::format($gesamtSumme) }}@if ($anzahlStorniert > 0) · {{ $anzahlStorniert }} storniert (nicht mitgezählt)@endif</p>
  <table>
    <thead><tr><th>Nr.</th><th>Datum</th><th>Benutzer</th><th>Status</th><th>Positionen</th><th>Tickets</th><th>Summe</th><th></th></tr></thead>
    <tbody>
    @forelse ($bestellungen as $bestellung)
      <tr @class(['storniert' => $bestellung->istStorniert()])>
        <td>{{ $bestellung->id }}</td>
        <td>{{ $bestellung->created_at->format('d.m.Y H:i') }}</td>
        <td>{{ $benutzer[$bestellung->user_id] ?? 'gelöschter Benutzer (#'.$bestellung->user_id.')' }}</td>
        <td>
          @if ($bestellung->istStorniert())
            <span class="badge badge-gesperrt">Storniert</span>
          @else
            <span @class(['badge', 'badge-ausstehend' => $bestellung->status === 'unbezahlt', 'badge-aktiv' => $bestellung->status === 'bezahlt', 'badge-gedruckt' => $bestellung->status === 'gedruckt'])>{{ \App\Models\Bestellung::STATUS[$bestellung->status] ?? ucfirst($bestellung->status) }}</span>
          @endif
        </td>
        <td>
          @foreach ($bestellung->positionen as $position)
            <div>
              <strong>{{ $position->veranstaltung }}</strong>: {{ $position->anzahl }} {{ $position->anzahl === 1 ? 'Ticket' : 'Tickets' }}, {{ \App\Support\Geld::format($position->summe) }}
              <div class="muted">
                @foreach ((array) $position->kategorien as $kategorie => $zeile)
                  {{ $zeile['anzahl'] }} × {{ \App\Models\Sitzplatz::KATEGORIEN[$kategorie] ?? ucfirst($kategorie) }} à {{ \App\Support\Geld::format($zeile['einzelpreis']) }}@if (! $loop->last), @endif
                @endforeach
              </div>
              <details><summary class="muted">Plätze anzeigen</summary><div class="muted">{{ $position->plaetze }}</div></details>
            </div>
          @endforeach
          @if ($bestellung->mitglieder->isNotEmpty())
            <div><strong>Mitglieder:</strong> {{ $bestellung->mitglieder->map(fn ($z) => $mitgliedernamen[$z->mitglied_id] ?? 'gelöschtes Mitglied (#'.$z->mitglied_id.')')->join(', ') }}</div>
          @endif
        </td>
        <td>{{ $bestellung->anzahl_tickets }}</td>
        <td>{{ \App\Support\Geld::format($bestellung->summe) }}</td>
        <td class="actions">
          @if ($bestellung->istStorniert())
            <span class="muted">storniert am {{ $bestellung->storniert_am->format('d.m.Y H:i') }}@if ($bestellung->storniert_von_user_id) von {{ $benutzer[$bestellung->storniert_von_user_id] ?? 'gelöschter Benutzer' }}@endif</span>
          @else
          @can('stornieren')
            <form method="post" action="{{ route('bestellungen.stornieren', $bestellung) }}"
                  onsubmit="return confirm('Bestellung Nr. {{ $bestellung->id }} mit {{ $bestellung->anzahl_tickets }} Tickets ({{ \App\Support\Geld::format($bestellung->summe) }}) wirklich stornieren? Die Plätze werden wieder frei.')">
              @csrf
              <button type="submit" class="danger">Stornieren</button>
            </form>
          @endcan
          @can('bestellungen-verwalten')
            @if ($bestellung->mitgliederAenderbar())
              <a href="{{ route('bestellungen.mitglieder', $bestellung) }}">Mitglieder hinzufügen</a>
            @endif
            @if ($bestellung->status === 'unbezahlt')
              <form method="post" action="{{ route('bestellungen.bezahlt', $bestellung) }}">@csrf<button type="submit">Als bezahlt markieren</button></form>
            @elseif ($bestellung->status === 'bezahlt')
              <form method="post" action="{{ route('bestellungen.gedruckt', $bestellung) }}">@csrf<button type="submit">Als gedruckt markieren</button></form>
            @endif
          @endcan
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="8" class="muted">Noch keine Bestellung abgeschlossen.</td></tr>
    @endforelse
    </tbody>
  </table>
  <div class="pager">{{ $bestellungen->links() }}</div>
</div>
@endsection
