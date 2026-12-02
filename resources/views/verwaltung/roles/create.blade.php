@extends('layout')
@section('title', 'Rolle anlegen')
@section('content')
<div class="page">
  <h1>Rolle anlegen</h1>
  <form class="card wide" method="post" action="{{ route('verwaltung.roles.store') }}">
    @csrf
    @include('verwaltung.roles._form')
    <button type="submit">Speichern</button>
    <a href="{{ route('verwaltung.roles.index') }}">Abbrechen</a>
  </form>
</div>
@endsection
