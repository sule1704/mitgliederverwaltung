<label>Bezeichnung<input name="label" value="{{ old('label', $zusatzfeld->label) }}" required maxlength="50"></label>
@error('label')<div class="err">{{ $message }}</div>@enderror
<label>Name (technisch, ohne Leerzeichen)<input name="name" value="{{ old('name', $zusatzfeld->name) }}" required maxlength="50"></label>
@error('name')<div class="err">{{ $message }}</div>@enderror
<label>Datentyp
  <select name="datentyp" required>
    @foreach (\App\Enums\Datentyp::options() as $key => $text)
      <option value="{{ $key }}" @selected((int) old('datentyp', $zusatzfeld->datentyp) === $key)>{{ $text }}</option>
    @endforeach
  </select>
</label>
@error('datentyp')<div class="err">{{ $message }}</div>@enderror
