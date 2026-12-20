@extends('layout')
@section('title', 'Mitglieder in Bestellungen')
@section('content')
<div class="page">
  <h1>Bestellungen</h1>
  <div class="tabs">
    <a href="{{ route('bestellungen.index') }}">Bestellungen</a>
    <a href="{{ route('bestellungen.mitgliederliste') }}" class="aktiv">Mitglieder in Bestellungen</a>
  </div>
  <form class="filter" method="get" action="{{ route('bestellungen.mitgliederliste') }}">
    <label>Veranstaltungsjahr
      <select name="jahr" onchange="this.form.submit()">
        @foreach ($jahre as $jahr)
          <option value="{{ $jahr }}" @selected($gewaehlt === $jahr)>{{ $jahr }}</option>
        @endforeach
        <option value="alle" @selected($gewaehlt === null)>Alle</option>
      </select>
    </label>
    <noscript><button type="submit">Filtern</button></noscript>
  </form>
  <p class="muted">{{ $zeilen->pluck('mitglied_id')->unique()->count() }} {{ $zeilen->pluck('mitglied_id')->unique()->count() === 1 ? 'Mitglied' : 'Mitglieder' }} in nicht stornierten Bestellungen{{ $gewaehlt !== null ? ' ('.$gewaehlt.')' : '' }}</p>
  <table>
    <thead><tr><th>Mitglied</th><th>Nr.</th><th>Veranstaltungsjahr</th><th>Bestellung</th><th>Veranstaltung</th><th>Status</th></tr></thead>
    <tbody>
    @forelse ($zeilen as $zeile)
      @php($bestellung = $zeile['bestellung'])
      <tr>
        <td>{{ $namen[$zeile['mitglied_id']] ?? 'gelöschtes Mitglied' }}</td>
        <td>{{ $zeile['mitglied_id'] }}</td>
        <td>{{ $zeile['jahr'] }}</td>
        <td>Nr. {{ $bestellung->id }}</td>
        <td>{{ $bestellung->positionen->pluck('veranstaltung')->unique()->join(', ') ?: '–' }}</td>
        <td><span @class(['badge', 'badge-ausstehend' => $bestellung->status === 'unbezahlt', 'badge-aktiv' => $bestellung->status === 'bezahlt', 'badge-gedruckt' => $bestellung->status === 'gedruckt'])>{{ \App\Models\Bestellung::STATUS[$bestellung->status] ?? ucfirst($bestellung->status) }}</span></td>
      </tr>
    @empty
      <tr><td colspan="6" class="muted">Keine Mitglieder in Bestellungen{{ $gewaehlt !== null ? ' für '.$gewaehlt : '' }}.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
@endsection
