@extends('layout')
@section('title', 'Mitglieder zur Bestellung')
@section('content')
<div class="page">
  <h1>Bestellung Nr. {{ $bestellung->id }}: Mitglieder</h1>
  <p class="muted">{{ $bestellung->anzahl_tickets }} Tickets · {{ \App\Support\Geld::format($bestellung->summe) }} · Status {{ \App\Models\Bestellung::STATUS[$bestellung->status] }}. Mitglieder lassen sich nur ändern, solange die Bestellung unbezahlt ist. Pro Veranstaltungsjahr ({{ implode(', ', $jahre) }}) kann ein Mitglied nur in einer Bestellung eingetragen sein.</p>
  @if (session('status'))<div class="ok">{{ session('status') }}</div>@endif
  @error('mitglied_id')<div class="err">{{ $message }}</div>@enderror

  <h2>Zugeordnet ({{ $zugeordnet->count() }})</h2>
  @forelse ($bestellung->mitglieder as $zuordnung)
    <form method="post" action="{{ route('bestellungen.mitglieder.destroy', [$bestellung, $zuordnung->mitglied_id]) }}" class="mitglied-zeile">
      @csrf @method('DELETE')
      <span>{{ $zugeordnet[$zuordnung->mitglied_id] ?? 'gelöschtes Mitglied' }} <span class="muted">(Nr. {{ $zuordnung->mitglied_id }})</span></span>
      <button type="submit" class="danger">Entfernen</button>
    </form>
  @empty
    <p class="muted">Noch kein Mitglied zugeordnet.</p>
  @endforelse

  <h2>Mitglied hinzufügen</h2>
  <form method="get" action="{{ route('bestellungen.mitglieder', $bestellung) }}" class="filter">
    <label>Suche in der Mitgliederliste<input name="q" value="{{ $suche }}" placeholder="Name, Vorname, Ort oder Nr." autofocus></label>
    <button type="submit">Suchen</button>
  </form>
  @if ($suche === '')
    <p class="muted">Suchbegriff eingeben. Es werden aktive Mitglieder angezeigt, die noch nicht zugeordnet sind.</p>
  @elseif ($treffer->isEmpty())
    <p class="muted">Keine passenden aktiven Mitglieder gefunden.</p>
  @else
    <table>
      <thead><tr><th>Nr.</th><th>Name</th><th>Ort</th><th></th></tr></thead>
      <tbody>
      @foreach ($treffer as $mitglied)
        <tr>
          <td>{{ $mitglied->id }}</td>
          <td>{{ $mitglied->voller_name }}</td>
          <td>{{ $mitglied->plz }} {{ $mitglied->ort }}</td>
          <td class="actions">
            @if ($belegt->has($mitglied->id))
              <span class="muted">{{ $belegt[$mitglied->id]['jahr'] }} schon in Bestellung Nr. {{ $belegt[$mitglied->id]['bestellung']->id }}</span>
            @else
              <form method="post" action="{{ route('bestellungen.mitglieder.store', $bestellung) }}">
                @csrf
                <input type="hidden" name="mitglied_id" value="{{ $mitglied->id }}">
                <input type="hidden" name="q" value="{{ $suche }}">
                <button type="submit">Hinzufügen</button>
              </form>
            @endif
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
    @if ($treffer->count() === 25)<p class="muted">Es werden höchstens 25 Treffer angezeigt, bitte die Suche eingrenzen.</p>@endif
  @endif
  <p><a href="{{ route('bestellungen.index') }}">Zurück zu den Bestellungen</a></p>
</div>
@endsection
