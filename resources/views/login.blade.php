@extends('layout')
@section('title', 'Login')
@section('content')
<div class="center">
  <form class="card" method="post" action="{{ url('/login') }}">
    @csrf
    <h2>Anmeldung</h2>
    <label>Benutzername<input name="name" value="{{ old('name') }}" required autofocus></label>
    <label>Passwort<input type="password" name="password" required></label>
    @error('name')<div class="err">{{ $message }}</div>@enderror
    @error('password')<div class="err">{{ $message }}</div>@enderror
    <button type="submit" style="width:100%">Anmelden</button>
  </form>
</div>
@endsection
