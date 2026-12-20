@extends('layout')
@section('title', 'Benutzer')
@section('content')
<div class="page">
  <h1>Benutzer</h1>
  @if (session('status'))<div class="ok">{{ session('status') }}</div>@endif
  @error('delete')<div class="err">{{ $message }}</div>@enderror
  @error('flag')<div class="err">{{ $message }}</div>@enderror
  @error('password')<div class="err">{{ $message }}</div>@enderror
  @if ($users->contains(fn ($u) => $u->must_change_password && ! $u->password_locked))
    <div class="warnhinweis">Ein oder mehrere Benutzer haben noch kein persönliches Passwort gesetzt.</div>
  @endif
  <div class="toolbar"><a class="btn" href="{{ route('verwaltung.users.create') }}">Benutzer anlegen</a></div>
  <table>
    <thead><tr><th>Benutzername</th><th>E-Mail</th><th>Rollen</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @foreach ($users as $user)
      <tr>
        <td>{{ $user->name }}</td>
        <td>{{ $user->email }}</td>
        <td>{{ $user->roles->pluck('name')->join(', ') ?: '–' }}</td>
        <td>
          @switch ($user->passwordStatus())
            @case('gesperrt')<span class="badge badge-gesperrt" title="Der Benutzer kann sein Passwort nicht selbst ändern">Passwort gesperrt</span>@break
            @case('ausstehend')<span class="badge badge-ausstehend" title="Der Benutzer muss beim nächsten Login ein neues Passwort vergeben">Passwort ausstehend</span>@break
            @default<span class="badge badge-aktiv">Aktiv</span>
          @endswitch
        </td>
        <td class="actions">
          <form method="post" action="{{ route('verwaltung.users.password.reset', $user) }}" class="inline-reset">
            @csrf
            <input type="password" name="password" placeholder="Neues Passwort" minlength="8" autocomplete="new-password" required>
            <button type="submit">Setzen</button>
          </form>
          @foreach (['must_change_password' => ['Passwort neu setzen', 'Benutzer muss beim nächsten Login ein neues Passwort vergeben'], 'password_locked' => ['Passwort nicht änderbar', 'Benutzer kann sein Passwort nicht selbst ändern']] as $flag => [$label, $tip])
            <form method="post" action="{{ route('verwaltung.users.flag', $user) }}" class="flag-form" title="{{ $tip }}">
              @csrf
              <input type="hidden" name="flag" value="{{ $flag }}">
              <input type="hidden" name="value" value="{{ $user->{$flag} ? 0 : 1 }}">
              <label><input type="checkbox" @checked($user->{$flag}) @disabled($user->is(auth()->user())) onchange="this.form.submit()"> {{ $label }}</label>
              <noscript><button type="submit">OK</button></noscript>
            </form>
          @endforeach
          <div class="zeilenaktionen">
          <a href="{{ route('verwaltung.users.edit', $user) }}">Ändern</a>
          <form method="post" action="{{ route('verwaltung.users.destroy', $user) }}"
                onsubmit="return confirm('Benutzer {{ e($user->name) }} wirklich löschen?')">
            @csrf @method('DELETE')
            <button type="submit" class="danger">Löschen</button>
          </form>
          </div>
        </td>
      </tr>
    @endforeach
    </tbody>
  </table>
</div>
@endsection
