@php($editing = isset($user))
<label>Benutzername<input name="name" value="{{ old('name', $user->name ?? '') }}" required></label>
@error('name')<div class="err">{{ $message }}</div>@enderror
<label>E-Mail<input type="email" name="email" value="{{ old('email', $user->email ?? '') }}" required></label>
@error('email')<div class="err">{{ $message }}</div>@enderror
<label>Passwort{{ $editing ? ' (leer lassen = unverändert)' : '' }}
  <input type="password" name="password" autocomplete="new-password" {{ $editing ? '' : 'required' }}>
</label>
@error('password')<div class="err">{{ $message }}</div>@enderror
<label>Passwort wiederholen<input type="password" name="password_confirmation" autocomplete="new-password"></label>
<label>Rollen</label>
<div class="checks">
  @php($selected = collect(old('roles', $editing ? $user->roles->pluck('id')->all() : []))->map(fn ($id) => (int) $id))
  @forelse ($roles as $role)
    <label><input type="checkbox" name="roles[]" value="{{ $role->id }}" @checked($selected->contains($role->id))> {{ $role->name }}</label>
  @empty
    <span class="muted">Noch keine Rollen vorhanden.</span>
  @endforelse
</div>
@error('roles')<div class="err">{{ $message }}</div>@enderror
@error('roles.*')<div class="err">{{ $message }}</div>@enderror
