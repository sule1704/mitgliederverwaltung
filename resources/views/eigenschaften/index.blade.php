@extends('layout')
@section('title', 'Eigenschaften')
@section('content')
<div class="page">
  <h1>Eigenschaften</h1>
  @if (session('status'))<div class="ok">{{ session('status') }}</div>@endif
  @error('delete')<div class="err">{{ $message }}</div>@enderror
  <div class="toolbar">
    <a class="btn" href="{{ route('verwaltung.eigenschaftgruppen.create') }}">Gruppe anlegen</a>
    <a class="btn" href="{{ route('verwaltung.eigenschaften.create') }}">Eigenschaft anlegen</a>
  </div>
  @forelse ($gruppen as $gruppe)
    <h3>
      {{ $gruppe->bezeichnung }}
      @if ($gruppe->pflicht)<span class="muted">· Pflicht</span>@endif
      @if ($gruppe->max1)<span class="muted">· höchstens eine</span>@endif
    </h3>
    <p class="actions">
      <a href="{{ route('verwaltung.eigenschaftgruppen.edit', $gruppe) }}">Gruppe ändern</a>
      <a href="{{ route('verwaltung.eigenschaften.create', ['gruppe' => $gruppe->id]) }}">Eigenschaft hinzufügen</a>
      @if ($gruppe->eigenschaften->isEmpty())
      <form method="post" action="{{ route('verwaltung.eigenschaftgruppen.destroy', $gruppe) }}"
            onsubmit="return confirm('Gruppe {{ e($gruppe->bezeichnung) }} wirklich löschen?')">
        @csrf @method('DELETE')
        <button type="submit" class="danger">Gruppe löschen</button>
      </form>
      @endif
    </p>
    @if ($gruppe->eigenschaften->isNotEmpty())
    <table>
      <thead><tr><th>Eigenschaft</th><th>Mitglieder</th><th></th></tr></thead>
      <tbody>
      @foreach ($gruppe->eigenschaften as $eigenschaft)
        <tr>
          <td>{{ $eigenschaft->bezeichnung }}</td>
          <td>{{ $eigenschaft->mitglieder_count }}</td>
          <td class="actions"><a href="{{ route('verwaltung.eigenschaften.edit', $eigenschaft) }}">Ändern</a></td>
        </tr>
      @endforeach
      </tbody>
    </table>
    @endif
  @empty
    <p class="muted">Noch keine Eigenschaften angelegt.</p>
  @endforelse
</div>
@endsection
