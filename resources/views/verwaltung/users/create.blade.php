@extends('layout')
@section('title', 'Benutzer anlegen')
@section('content')
<div class="page">
  <h1>Benutzer anlegen</h1>
  <form class="card wide" method="post" action="{{ route('verwaltung.users.store') }}">
    @csrf
    @include('verwaltung.users._form')
    <button type="submit">Speichern</button>
    <a href="{{ route('verwaltung.users.index') }}">Abbrechen</a>
  </form>
</div>
@endsection
