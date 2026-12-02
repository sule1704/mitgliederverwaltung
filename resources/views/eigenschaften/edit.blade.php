@extends('layout')
@section('title', 'Eigenschaft ändern')
@section('content')
<div class="page">
  <h1>Eigenschaft ändern</h1>
  <form class="card wide" method="post" action="{{ route('verwaltung.eigenschaften.update', $eigenschaft) }}">
    @csrf @method('PUT')
    @include('eigenschaften._form')
    <button type="submit">Speichern</button>
    <a href="{{ route('verwaltung.eigenschaftgruppen.index') }}">Abbrechen</a>
  </form>
  <form method="post" action="{{ route('verwaltung.eigenschaften.destroy', $eigenschaft) }}" style="margin-top:1rem"
        onsubmit="return confirm('Eigenschaft {{ e($eigenschaft->bezeichnung) }} wirklich löschen? Sie wird bei {{ $eigenschaft->mitglieder_count }} Mitgliedern entfernt.')">
    @csrf @method('DELETE')
    <button type="submit" style="background:#b91c1c;color:#fff;border:0;border-radius:4px">Eigenschaft löschen ({{ $eigenschaft->mitglieder_count }} Mitglieder)</button>
  </form>
</div>
@endsection
