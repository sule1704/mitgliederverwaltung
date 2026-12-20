<label>Name<input name="name" value="{{ old('name', $prunksitzung->name) }}" required maxlength="100"></label>
@error('name')<div class="err">{{ $message }}</div>@enderror
<label>Datum<input type="date" name="datum" value="{{ old('datum', $prunksitzung->datum?->format('Y-m-d')) }}" required></label>
@error('datum')<div class="err">{{ $message }}</div>@enderror
<div class="grid">
  <div>
    <label>Einlass (24 Std., HH:MM)<input name="einlass" value="{{ old('einlass', substr((string) $prunksitzung->einlass, 0, 5)) }}" required maxlength="5" placeholder="18:30" inputmode="numeric" autocomplete="off" pattern="([01]?[0-9]|2[0-3])[:.,]?[0-5][0-9]" title="Uhrzeit im 24-Stunden-Format, z. B. 18:30"></label>
    @error('einlass')<div class="err">{{ $message }}</div>@enderror
  </div>
  <div>
    <label>Beginn (24 Std., HH:MM)<input name="beginn" value="{{ old('beginn', substr((string) $prunksitzung->beginn, 0, 5)) }}" required maxlength="5" placeholder="18:30" inputmode="numeric" autocomplete="off" pattern="([01]?[0-9]|2[0-3])[:.,]?[0-5][0-9]" title="Uhrzeit im 24-Stunden-Format, z. B. 18:30"></label>
    @error('beginn')<div class="err">{{ $message }}</div>@enderror
  </div>
</div>
<h3>Ticketpreise</h3>
<div class="grid">
  @foreach (['preis_normal' => 'Normal', 'preis_aktiv' => 'Aktiv', 'preis_frei' => 'Frei'] as $feld => $label)
    <div>
      <label>{{ $label }} (€)<input name="{{ $feld }}" value="{{ old($feld, $prunksitzung->{$feld}) }}" required inputmode="decimal" placeholder="0,00" maxlength="9"></label>
      @error($feld)<div class="err">{{ $message }}</div>@enderror
    </div>
  @endforeach
</div>
<div class="muted">Feste Kategorien: Normal (Standard), Aktiv und Frei. Beim Verkauf im Stuhlplan wird die Kategorie gewählt. Eingabe mit Komma oder Punkt, 0 = kostenlos.</div>
<h3>Logo für das Ticket</h3>
@php($logo = $prunksitzung->exists ? $prunksitzung->logo : null)
@if ($logo)
  <div class="muted">{{ $logo->dateiname }} · {{ $logo->breite }} × {{ $logo->hoehe }} Pixel · {{ $logo->groesseLesbar() }}</div>
  <div class="checks"><label><input type="checkbox" name="logo_entfernen" value="1"> Logo entfernen</label></div>
@endif
<div class="logo-zeile">
  <label>{{ $logo ? 'Logo ersetzen' : 'Logo importieren' }} (optional)<input type="file" name="logo" id="logoDatei" accept="image/png,image/jpeg"></label>
  <div class="logo-vorschau" id="logoVorschau" title="Vorschau mit 10 % der Auflösung" @if (! $logo) hidden @endif>
    @if ($logo)<img src="{{ route('prunksitzungen.logo', $prunksitzung) }}?v={{ $logo->updated_at->timestamp }}" alt="Logo {{ $prunksitzung->name }}" style="width:{{ max(1, round($logo->breite * 0.1)) }}px;height:{{ max(1, round($logo->hoehe * 0.1)) }}px">@else<img alt="Vorschau des gewählten Logos">@endif
  </div>
</div>
<script>
  (function () {
    var feld = document.getElementById('logoDatei');
    var box = document.getElementById('logoVorschau');
    if (!feld || !box) { return; }
    var bild = box.querySelector('img');
    feld.addEventListener('change', function () {
      var datei = feld.files && feld.files[0];
      if (!datei) { return; }
      var url = URL.createObjectURL(datei);
      var probe = new Image();
      probe.onload = function () {
        bild.style.width = Math.max(1, Math.round(probe.naturalWidth * 0.1)) + 'px';
        bild.style.height = Math.max(1, Math.round(probe.naturalHeight * 0.1)) + 'px';
        bild.src = url;
        box.hidden = false;
      };
      probe.onerror = function () { box.hidden = true; };
      probe.src = url;
    });
  })();
</script>
<div class="muted">PNG oder JPG, höchstens 2 MB und 4000 × 4000 Pixel. Das Logo erscheint später auf dem gedruckten Ticket.</div>
@error('logo')<div class="err">{{ $message }}</div>@enderror
<label>Saalaufteilung (optional)
  <input name="saalaufteilung" value="{{ old('saalaufteilung', $prunksitzung->saalaufteilung) }}" placeholder="3,4/2,4/3,4" maxlength="100">
</label>
<div class="muted">Tische pro Block, Blöcke mit Komma, Reihen mit / getrennt. Beispiel 3,4/2,4/3,4 = drei Reihen mit je zwei Blöcken (3+4, 2+4, 3+4 Tische). Leer = Standard der Halle (3,4/2,4/3,4). Die Tische stehen in jedem Block rechtsbündig.</div>
@error('saalaufteilung')<div class="err">{{ $message }}</div>@enderror
