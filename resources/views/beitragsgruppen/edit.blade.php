@extends('layout')
@section('title', 'Beitragsgruppe ändern')
@section('content')
<div class="page">
  <h1>Beitragsgruppe ändern</h1>
  <form class="card wide" method="post" action="{{ route('verwaltung.beitragsgruppen.update', $beitragsgruppe) }}">
    @csrf @method('PUT')
    @include('beitragsgruppen._form')
    <button type="submit">Speichern</button>
    <a href="{{ route('verwaltung.beitragsgruppen.index') }}">Abbrechen</a>
  </form>
</div>
@endsection
