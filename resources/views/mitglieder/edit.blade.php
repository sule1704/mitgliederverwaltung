@extends('layout')
@section('title', 'Mitglied ändern')
@section('content')
<div class="page">
  <h1>{{ $mitglied->voller_name }}</h1>
  @if (session('status'))<div class="ok">{{ session('status') }}</div>@endif
  <form class="card xl" style="width:100%" method="post" action="{{ route('mitglieder.update', $mitglied) }}">
    @csrf @method('PUT')
    @include('mitglieder._form')
    <button type="submit">Speichern</button>
    <a href="{{ route('mitglieder.index') }}">Zur Liste</a>
  </form>
  <form method="post" action="{{ route('mitglieder.destroy', $mitglied) }}" style="margin-top:1rem"
        onsubmit="return confirm('Mitglied {{ e($mitglied->voller_name) }} wirklich löschen?')">
    @csrf @method('DELETE')
    <button type="submit" style="background:#b91c1c;color:#fff;border:0;border-radius:4px">Mitglied löschen</button>
  </form>
</div>
@endsection
