<label>Bezeichnung<input name="bezeichnung" value="{{ old('bezeichnung', $gruppe->bezeichnung ?? '') }}" required maxlength="30"></label>
@error('bezeichnung')<div class="err">{{ $message }}</div>@enderror
<div class="checks">
  <label><input type="checkbox" name="pflicht" value="1" @checked(old('pflicht', $gruppe->pflicht ?? false))> Pflicht (mindestens eine Eigenschaft wählen)</label>
  <label><input type="checkbox" name="max1" value="1" @checked(old('max1', $gruppe->max1 ?? false))> Höchstens eine Eigenschaft</label>
</div>
