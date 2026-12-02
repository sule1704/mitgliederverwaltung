@extends('layout')
@section('title', 'Gruppe ändern')
@section('content')
<div class="page">
  <h1>Gruppe ändern</h1>
  <form class="card wide" method="post" action="{{ route('verwaltung.eigenschaftgruppen.update', $gruppe) }}">
    @csrf @method('PUT')
    @include('eigenschaften._gruppe_form')
    <button type="submit">Speichern</button>
    <a href="{{ route('verwaltung.eigenschaftgruppen.index') }}">Abbrechen</a>
  </form>
</div>
@endsection
