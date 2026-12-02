@extends('layout')
@section('content')
<div class="page">
  <h1>Hello World</h1>
  <p>Angemeldet als <strong>{{ auth()->user()->name }}</strong>.</p>
</div>
@endsection
