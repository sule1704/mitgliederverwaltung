@extends('layout')
@section('title', 'Prunksitzung ändern')
@section('content')
<div class="page">
  <h1>Prunksitzung ändern</h1>
  <form class="card wide" method="post" enctype="multipart/form-data" action="{{ route('prunksitzungen.update', $prunksitzung) }}">
    @csrf @method('PUT')
    @include('prunksitzungen._form')
    <button type="submit">Speichern</button>
    <a href="{{ route('prunksitzungen.index') }}">Abbrechen</a>
  </form>
</div>
@endsection
