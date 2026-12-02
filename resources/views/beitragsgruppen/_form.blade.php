<label>Bezeichnung<input name="bezeichnung" value="{{ old('bezeichnung', $beitragsgruppe->bezeichnung ?? '') }}" required maxlength="30"></label>
@error('bezeichnung')<div class="err">{{ $message }}</div>@enderror
<label>Betrag (€)<input name="betrag" inputmode="decimal" value="{{ old('betrag', $beitragsgruppe->betrag ?? '') }}"></label>
@error('betrag')<div class="err">{{ $message }}</div>@enderror
<label>Beitragsart
  <select name="beitragsart">
    @foreach (\App\Enums\Beitragsart::options() as $key => $label)
      <option value="{{ $key }}" @selected((int) old('beitragsart', $beitragsgruppe->beitragsart ?? 0) === $key)>{{ $label }}</option>
    @endforeach
  </select>
</label>
@error('beitragsart')<div class="err">{{ $message }}</div>@enderror
<label>Notiz<input name="notiz" value="{{ old('notiz', $beitragsgruppe->notiz ?? '') }}" maxlength="200"></label>
@error('notiz')<div class="err">{{ $message }}</div>@enderror
