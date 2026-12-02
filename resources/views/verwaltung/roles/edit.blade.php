@extends('layout')
@section('title', 'Rolle ändern')
@section('content')
<div class="page">
  <h1>Rolle ändern</h1>
  <form class="card wide" method="post" action="{{ route('verwaltung.roles.update', $role) }}">
    @csrf @method('PUT')
    @include('verwaltung.roles._form')
    <button type="submit">Speichern</button>
    <a href="{{ route('verwaltung.roles.index') }}">Abbrechen</a>
  </form>
</div>
@endsection
