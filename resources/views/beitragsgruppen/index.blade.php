@extends('layout')
@section('title', 'Beitragsgruppen')
@section('content')
<div class="page">
  <h1>Beitragsgruppen</h1>
  @if (session('status'))<div class="ok">{{ session('status') }}</div>@endif
  @error('delete')<div class="err">{{ $message }}</div>@enderror
  <div class="toolbar"><a class="btn" href="{{ route('verwaltung.beitragsgruppen.create') }}">Beitragsgruppe anlegen</a></div>
  <table>
    <thead><tr><th>Bezeichnung</th><th>Betrag</th><th>Art</th><th>Mitglieder</th><th>Notiz</th><th></th></tr></thead>
    <tbody>
    @foreach ($beitragsgruppen as $gruppe)
      <tr>
        <td>{{ $gruppe->bezeichnung }}</td>
        <td>{{ $gruppe->betrag !== null ? number_format((float) $gruppe->betrag, 2, ',', '.').' €' : '–' }}</td>
        <td>{{ \App\Enums\Beitragsart::options()[$gruppe->beitragsart] ?? '' }}</td>
        <td>{{ $gruppe->mitglieder_count }}</td>
        <td>{{ $gruppe->notiz }}</td>
        <td class="actions">
          <a href="{{ route('verwaltung.beitragsgruppen.edit', $gruppe) }}">Ändern</a>
          <form method="post" action="{{ route('verwaltung.beitragsgruppen.destroy', $gruppe) }}"
                onsubmit="return confirm('Beitragsgruppe {{ e($gruppe->bezeichnung) }} wirklich löschen?')">
            @csrf @method('DELETE')
            <button type="submit" class="danger">Löschen</button>
          </form>
        </td>
      </tr>
    @endforeach
    </tbody>
  </table>
</div>
@endsection
