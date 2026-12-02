@extends('layout')
@section('title', 'Warenkorb')
@section('content')
<div class="page">
  <h1>Warenkorb</h1>
  @if (session('status'))<div class="ok">{{ session('status') }}</div>@endif
  @error('checkout')<div class="err">{{ $message }}</div>@enderror

  @if ($positionen->isEmpty())
    <p class="muted">Der Warenkorb ist leer. Plätze im Stuhlplan einer Veranstaltung auf „Verkauft“ setzen, um sie hierher zu legen. Bereits gekaufte Tickets stehen unter <a href="{{ route('bestellungen.index') }}">Bestellungen</a>.</p>
  @else
    <table>
      <thead><tr><th>Veranstaltung</th><th>Tickets</th><th>Preis</th><th></th></tr></thead>
      <tbody>
      @foreach ($positionen as $position)
        <tr>
          <td>
            <a href="{{ route('prunksitzungen.show', $position['prunksitzung']) }}">{{ $position['prunksitzung']->name }}</a>
            <div class="muted">{{ $position['prunksitzung']->datum->format('d.m.Y') }}</div>
            <details><summary class="muted">Plätze anzeigen</summary><div class="muted">{{ $position['plaetze']->implode('; ') }}</div></details>
          </td>
          <td>{{ $position['anzahl'] }}</td>
          <td>
            {{ \App\Support\Geld::format($position['summe']) }}
            <div class="muted">
              @foreach ($position['kategorien'] as $kategorie => $zeile)
                {{ $zeile['anzahl'] }} × {{ \App\Models\Sitzplatz::KATEGORIEN[$kategorie] }} à {{ \App\Support\Geld::format($zeile['einzelpreis']) }}<br>
              @endforeach
            </div>
          </td>
          <td class="actions">
            <form method="post" action="{{ route('warenkorb.position.destroy', $position['prunksitzung']) }}"
                  onsubmit="return confirm('{{ e($position['prunksitzung']->name) }} mit {{ $position['anzahl'] }} Tickets aus dem Warenkorb entfernen? Die Plätze werden wieder frei.')">
              @csrf @method('DELETE')
              <button type="submit" class="danger">Entfernen</button>
            </form>
          </td>
        </tr>
      @endforeach
      </tbody>
      <tfoot><tr><th>Gesamt</th><th>{{ $gesamt }}</th><th>{{ \App\Support\Geld::format($gesamtsumme) }}</th><th></th></tr></tfoot>
    </table>
    <form method="post" action="{{ route('warenkorb.checkout') }}" style="margin-top:1rem"
          onsubmit="return confirm('{{ $gesamt }} Tickets für {{ \App\Support\Geld::format($gesamtsumme) }} jetzt kaufen?')">
      @csrf
      <button type="submit">Checkout ({{ $gesamt }} {{ $gesamt === 1 ? 'Ticket' : 'Tickets' }} kaufen, {{ \App\Support\Geld::format($gesamtsumme) }})</button>
    </form>
  @endif
</div>
@endsection
