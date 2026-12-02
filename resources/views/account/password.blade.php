@extends('layout')
@section('title', 'Passwort ändern')
@section('content')
<div class="page">
  <h1>Passwort ändern</h1>
  <form class="card wide" method="post" action="{{ route('account.password.update') }}">
    @csrf
    @method('PUT')
    @if (session('status'))<div class="ok">{{ session('status') }}</div>@endif
    <label>Aktuelles Passwort<input type="password" name="current_password" required autocomplete="current-password"></label>
    @error('current_password')<div class="err">{{ $message }}</div>@enderror
    <label>Neues Passwort<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
    @error('password')<div class="err">{{ $message }}</div>@enderror
    <label>Neues Passwort wiederholen<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
    <button type="submit">Passwort speichern</button>
  </form>
</div>
@endsection
