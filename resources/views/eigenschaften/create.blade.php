@extends('layout')
@section('title', 'Eigenschaft anlegen')
@section('content')
<div class="page">
  <h1>Eigenschaft anlegen</h1>
  <form class="card wide" method="post" action="{{ route('verwaltung.eigenschaften.store') }}">
    @csrf
    @include('eigenschaften._form')
    <button type="submit">Speichern</button>
    <a href="{{ route('verwaltung.eigenschaftgruppen.index') }}">Abbrechen</a>
  </form>
</div>
@endsection
