@extends('layout')
@section('title', 'Mitglied anlegen')
@section('content')
<div class="page">
  <h1>Mitglied anlegen</h1>
  <form class="card xl" style="width:100%" method="post" action="{{ route('mitglieder.store') }}">
    @csrf
    @include('mitglieder._form')
    <button type="submit">Speichern</button>
    <a href="{{ route('mitglieder.index') }}">Abbrechen</a>
  </form>
</div>
@endsection
