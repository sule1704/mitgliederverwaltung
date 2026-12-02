@extends('layout')
@section('title', 'Beitragsgruppe anlegen')
@section('content')
<div class="page">
  <h1>Beitragsgruppe anlegen</h1>
  <form class="card wide" method="post" action="{{ route('verwaltung.beitragsgruppen.store') }}">
    @csrf 
    @include('beitragsgruppen._form')
    <button type="submit">Speichern</button>
    <a href="{{ route('verwaltung.beitragsgruppen.index') }}">Abbrechen</a>
  </form>
</div>
@endsection
