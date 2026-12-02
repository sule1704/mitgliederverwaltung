@extends('layout')
@section('title', 'Gruppe anlegen')
@section('content')
<div class="page">
  <h1>Gruppe anlegen</h1>
  <form class="card wide" method="post" action="{{ route('verwaltung.eigenschaftgruppen.store') }}">
    @csrf
    @include('eigenschaften._gruppe_form')
    <button type="submit">Speichern</button>
    <a href="{{ route('verwaltung.eigenschaftgruppen.index') }}">Abbrechen</a>
  </form>
</div>
@endsection
