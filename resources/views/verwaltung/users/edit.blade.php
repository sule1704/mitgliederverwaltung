@extends('layout')
@section('title', 'Benutzer ändern')
@section('content')
<div class="page">
  <h1>Benutzer ändern</h1>
  <form class="card wide" method="post" action="{{ route('verwaltung.users.update', $user) }}">
    @csrf @method('PUT')
    @include('verwaltung.users._form')
    <button type="submit">Speichern</button>
    <a href="{{ route('verwaltung.users.index') }}">Abbrechen</a>
  </form>
</div>
@endsection
