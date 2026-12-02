@extends('layout')
@section('title', 'Zusatzfeld ändern')
@section('content')
<div class="page">
  <h1>Zusatzfeld ändern</h1>
  <form class="card wide" method="post" action="{{ route('verwaltung.zusatzfelder.update', $zusatzfeld) }}">
    @csrf @method('PUT')
    @include('zusatzfelder._form')
    @if ($zusatzfeld->werte_count > 0)<p class="muted">Der Datentyp lässt sich nicht ändern, solange {{ $zusatzfeld->werte_count }} Werte gespeichert sind.</p>@endif
    <button type="submit">Speichern</button>
    <a href="{{ route('verwaltung.zusatzfelder.index') }}">Abbrechen</a>
  </form>
</div>
@endsection
