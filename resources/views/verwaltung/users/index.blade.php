@extends('layout')
@section('title', 'Benutzer')
@section('content')
<div class="page">
  <h1>Benutzer</h1>
  @if (session('status'))<div class="ok">{{ session('status') }}</div>@endif
  @error('delete')<div class="err">{{ $message }}</div>@enderror
  <div class="toolbar"><a class="btn" href="{{ route('verwaltung.users.create') }}">Benutzer anlegen</a></div>
  <table>
    <thead><tr><th>Benutzername</th><th>E-Mail</th><th>Rollen</th><th></th></tr></thead>
    <tbody>
    @foreach ($users as $user)
      <tr>
        <td>{{ $user->name }}</td>
        <td>{{ $user->email }}</td>
        <td>{{ $user->roles->pluck('name')->join(', ') ?: '–' }}</td>
        <td class="actions">
          <a href="{{ route('verwaltung.users.edit', $user) }}">Ändern</a>
          <form method="post" action="{{ route('verwaltung.users.destroy', $user) }}"
                onsubmit="return confirm('Benutzer {{ e($user->name) }} wirklich löschen?')">
            @csrf @method('DELETE')
            <button type="submit" class="danger">Löschen</button>
          </form>
        </td>
      </tr>
    @endforeach
    </tbody>
  </table>
</div>
@endsection
