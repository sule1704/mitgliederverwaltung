@extends('layout')
@section('title', 'Rollen')
@section('content')
<div class="page">
  <h1>Rollen</h1>
  @if (session('status'))<div class="ok">{{ session('status') }}</div>@endif
  @error('delete')<div class="err">{{ $message }}</div>@enderror
  <div class="toolbar"><a class="btn" href="{{ route('verwaltung.roles.create') }}">Rolle anlegen</a></div>
  <table>
    <thead><tr><th>Name</th><th>Beschreibung</th><th>Benutzer</th><th></th></tr></thead>
    <tbody>
    @foreach ($roles as $role)
      <tr>
        <td>{{ $role->name }}@if ($role->istSystemrolle()) <span class="badge badge-aktiv" title="Systemrolle: Rechte hängen an der Rolle, nicht am Namen. Umbenennen ist möglich, löschen nicht.">System</span>@endif</td>
        <td>{{ $role->description }}</td>
        <td>{{ $role->users_count }}</td>
        <td class="actions">
          <a href="{{ route('verwaltung.roles.edit', $role) }}">Ändern</a>
          @unless ($role->istSystemrolle())
          <form method="post" action="{{ route('verwaltung.roles.destroy', $role) }}"
                onsubmit="return confirm('Rolle {{ e($role->name) }} wirklich löschen?')">
            @csrf @method('DELETE')
            <button type="submit" class="danger">Löschen</button>
          </form>
          @endunless
        </td>
      </tr>
    @endforeach
    </tbody>
  </table>
  <p class="muted">Rollen werden den Benutzern unter Verwaltung → Benutzer → Ändern zugewiesen.</p>
</div>
@endsection
