<label>Gruppe
  <select name="eigenschaftgruppe_id" required>
    @foreach ($gruppen as $gruppe)
      <option value="{{ $gruppe->id }}" @selected((int) old('eigenschaftgruppe_id', $eigenschaft->eigenschaftgruppe_id) === $gruppe->id)>{{ $gruppe->bezeichnung }}</option>
    @endforeach
  </select>
</label>
@error('eigenschaftgruppe_id')<div class="err">{{ $message }}</div>@enderror
<label>Bezeichnung<input name="bezeichnung" value="{{ old('bezeichnung', $eigenschaft->bezeichnung) }}" required maxlength="30"></label>
@error('bezeichnung')<div class="err">{{ $message }}</div>@enderror
