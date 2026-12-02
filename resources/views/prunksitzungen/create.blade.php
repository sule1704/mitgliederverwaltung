@extends('layout')
@section('title', 'Prunksitzung erzeugen')
@section('content')
<div class="page">
  <h1>Prunksitzung erzeugen</h1>
  <form class="card wide" method="post" enctype="multipart/form-data" action="{{ route('prunksitzungen.store') }}">
    @csrf
    @include('prunksitzungen._form')
    <button type="submit">Speichern</button>
    <a href="{{ route('prunksitzungen.index') }}">Abbrechen</a>
  </form>
</div>
@endsection
