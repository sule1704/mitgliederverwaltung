@extends('layout')
@section('title', 'Zusatzfeld anlegen')
@section('content')
<div class="page">
  <h1>Zusatzfeld anlegen</h1>
  <form class="card wide" method="post" action="{{ route('verwaltung.zusatzfelder.store') }}">
    @csrf
    @include('zusatzfelder._form')
    <button type="submit">Speichern</button>
    <a href="{{ route('verwaltung.zusatzfelder.index') }}">Abbrechen</a>
  </form>
</div>
@endsection
