@extends('layout')
@section('title', 'Zusatzfelder')
@section('content')
<div class="page">
  <h1>Zusatzfelder</h1>
  @if (session('status'))<div class="ok">{{ session('status') }}</div>@endif
  <div class="toolbar"><a class="btn" href="{{ route('verwaltung.zusatzfelder.create') }}">Zusatzfeld anlegen</a></div>
  <table>
    <thead><tr><th>Bezeichnung</th><th>Name</th><th>Datentyp</th><th>Werte</th><th></th></tr></thead>
    <tbody>
    @foreach ($zusatzfelder as $feld)
      <tr>
        <td>{{ $feld->label }}</td>
        <td class="muted">{{ $feld->name }}</td>
        <td>{{ \App\Enums\Datentyp::options()[$feld->datentyp] ?? '' }}</td>
        <td>{{ $feld->werte_count }}</td>
        <td class="actions">
          <a href="{{ route('verwaltung.zusatzfelder.edit', $feld) }}">Ändern</a>
          <form method="post" action="{{ route('verwaltung.zusatzfelder.destroy', $feld) }}"
                onsubmit="return confirm('Zusatzfeld {{ e($feld->label) }} mit {{ $feld->werte_count }} Werten wirklich löschen?')">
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
