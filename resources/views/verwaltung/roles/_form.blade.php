<label>Name<input name="name" value="{{ old('name', $role->name ?? '') }}" required></label>
@error('name')<div class="err">{{ $message }}</div>@enderror
<label>Beschreibung<input name="description" value="{{ old('description', $role->description ?? '') }}"></label>
@error('description')<div class="err">{{ $message }}</div>@enderror
