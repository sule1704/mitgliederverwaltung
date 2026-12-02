@php
    $personenarten = ['n' => 'Natürliche Person', 'j' => 'Juristische Person'];
    $adresstypOptionen = $adresstypen->pluck('bezeichnung', 'id')->all();
    $gruppenOptionen = $beitragsgruppen->pluck('bezeichnung', 'id')->all();
@endphp
<div class="tabs" role="tablist">
  <button type="button" data-tab="grunddaten" class="active">Grunddaten</button>
  <button type="button" data-tab="zahlung">Zahlung</button>
  <button type="button" data-tab="mitgliedschaft">Mitgliedschaft</button>
  <button type="button" data-tab="eigenschaften">Eigenschaften</button>
  <button type="button" data-tab="zusatzfelder">Zusatzfelder</button>
  <button type="button" data-tab="vermerke">Vermerke</button>
</div>

<div class="tabpane active" id="tab-grunddaten">
  <div class="grid">
    @include('mitglieder._select', ['name' => 'adresstyp_id', 'label' => 'Adresstyp', 'options' => $adresstypOptionen, 'required' => true])
    @include('mitglieder._select', ['name' => 'personenart', 'label' => 'Personenart', 'options' => $personenarten, 'required' => true])
    @include('mitglieder._field', ['name' => 'anrede', 'label' => 'Anrede', 'max' => 40])
    @include('mitglieder._field', ['name' => 'titel', 'label' => 'Titel', 'max' => 40])
    @include('mitglieder._field', ['name' => 'name', 'label' => 'Name', 'max' => 40, 'required' => true])
    @include('mitglieder._field', ['name' => 'vorname', 'label' => 'Vorname', 'max' => 40])
    @include('mitglieder._field', ['name' => 'adressierungszusatz', 'label' => 'Adressierungszusatz', 'max' => 40, 'class' => 'full'])
    @include('mitglieder._field', ['name' => 'strasse', 'label' => 'Straße', 'max' => 40, 'required' => true])
    @include('mitglieder._field', ['name' => 'plz', 'label' => 'PLZ', 'max' => 10, 'required' => true])
    @include('mitglieder._field', ['name' => 'ort', 'label' => 'Ort', 'max' => 40, 'required' => true])
    @include('mitglieder._field', ['name' => 'staat', 'label' => 'Staat', 'max' => 50])
    @include('mitglieder._field', ['name' => 'geburtsdatum', 'label' => 'Geburtsdatum', 'type' => 'date'])
    @include('mitglieder._select', ['name' => 'geschlecht', 'label' => 'Geschlecht', 'options' => \App\Enums\Geschlecht::options()])
    @include('mitglieder._field', ['name' => 'telefon_privat', 'label' => 'Telefon privat', 'max' => 20])
    @include('mitglieder._field', ['name' => 'telefon_dienstlich', 'label' => 'Telefon dienstlich', 'max' => 20])
    @include('mitglieder._field', ['name' => 'handy', 'label' => 'Handy', 'max' => 20])
    @include('mitglieder._field', ['name' => 'email', 'label' => 'E-Mail', 'type' => 'email', 'max' => 255])
    @include('mitglieder._field', ['name' => 'leitweg_id', 'label' => 'Leitweg-ID', 'max' => 50])
  </div>
</div>

<div class="tabpane" id="tab-zahlung">
  <div class="grid">
    @include('mitglieder._select', ['name' => 'zahlungsweg', 'label' => 'Zahlungsweg', 'options' => [0 => 'Standard'] + \App\Enums\Zahlungsweg::options()])
    @include('mitglieder._select', ['name' => 'zahlungsrhythmus', 'label' => 'Zahlungsrhythmus', 'options' => \App\Enums\Zahlungsrhythmus::options()])
    @include('mitglieder._select', ['name' => 'zahlungstermin', 'label' => 'Zahlungstermin', 'options' => \App\Enums\Zahlungstermin::options()])
    @include('mitglieder._field', ['name' => 'iban', 'label' => 'IBAN', 'max' => 34])
    @include('mitglieder._field', ['name' => 'bic', 'label' => 'BIC', 'max' => 11])
    @include('mitglieder._field', ['name' => 'kontoinhaber', 'label' => 'Kontoinhaber', 'max' => 70])
    @include('mitglieder._field', ['name' => 'mandat_id', 'label' => 'Mandat-ID', 'max' => 35])
    @include('mitglieder._field', ['name' => 'mandat_version', 'label' => 'Mandat-Version', 'type' => 'number'])
    @include('mitglieder._field', ['name' => 'mandat_datum', 'label' => 'Mandatsdatum', 'type' => 'date'])
    @include('mitglieder._field', ['name' => 'mandat_sequence', 'label' => 'Mandat-Sequenz', 'max' => 4])
  </div>
  <h3>Abweichender Kontoinhaber</h3>
  <div class="grid">
    @include('mitglieder._select', ['name' => 'ktoi_personenart', 'label' => 'Personenart', 'options' => $personenarten])
    @include('mitglieder._field', ['name' => 'ktoi_anrede', 'label' => 'Anrede', 'max' => 40])
    @include('mitglieder._field', ['name' => 'ktoi_titel', 'label' => 'Titel', 'max' => 40])
    @include('mitglieder._field', ['name' => 'ktoi_name', 'label' => 'Name', 'max' => 40])
    @include('mitglieder._field', ['name' => 'ktoi_vorname', 'label' => 'Vorname', 'max' => 40])
    @include('mitglieder._field', ['name' => 'ktoi_adressierungszusatz', 'label' => 'Adressierungszusatz', 'max' => 40])
    @include('mitglieder._field', ['name' => 'ktoi_strasse', 'label' => 'Straße', 'max' => 40])
    @include('mitglieder._field', ['name' => 'ktoi_plz', 'label' => 'PLZ', 'max' => 10])
    @include('mitglieder._field', ['name' => 'ktoi_ort', 'label' => 'Ort', 'max' => 40])
    @include('mitglieder._field', ['name' => 'ktoi_staat', 'label' => 'Staat', 'max' => 50])
    @include('mitglieder._field', ['name' => 'ktoi_email', 'label' => 'E-Mail', 'type' => 'email', 'max' => 255])
    @include('mitglieder._select', ['name' => 'ktoi_geschlecht', 'label' => 'Geschlecht', 'options' => \App\Enums\Geschlecht::options()])
  </div>
</div>

<div class="tabpane" id="tab-mitgliedschaft">
  <div class="grid">
    @include('mitglieder._field', ['name' => 'externe_mitgliedsnummer', 'label' => 'Externe Mitgliedsnummer', 'max' => 50])
    @include('mitglieder._select', ['name' => 'beitragsgruppe_id', 'label' => 'Beitragsgruppe', 'options' => $gruppenOptionen])
    @include('mitglieder._field', ['name' => 'eintritt', 'label' => 'Eintritt', 'type' => 'date'])
    @include('mitglieder._field', ['name' => 'austritt', 'label' => 'Austritt', 'type' => 'date'])
    @include('mitglieder._field', ['name' => 'kuendigung', 'label' => 'Kündigung', 'type' => 'date'])
    @include('mitglieder._field', ['name' => 'sterbetag', 'label' => 'Sterbetag', 'type' => 'date'])
    @include('mitglieder._field', ['name' => 'individueller_beitrag', 'label' => 'Individueller Beitrag (€)', 'type' => 'number', 'step' => '0.01'])
  </div>
  @if ($mitglied->exists)
    <p class="muted">
      Mitgliedsnummer {{ $mitglied->id }}
      @if ($mitglied->eingabedatum) · eingegeben am {{ $mitglied->eingabedatum->format('d.m.Y') }} @endif
      @if ($mitglied->letzte_aenderung) · zuletzt geändert am {{ $mitglied->letzte_aenderung->format('d.m.Y') }} @endif
    </p>
  @endif
</div>

<div class="tabpane" id="tab-eigenschaften">
  @php($selectedEigenschaften = collect(old('eigenschaften', $gewaehlteEigenschaften))->map(fn ($id) => (int) $id))
  @error('eigenschaften')<div class="err">{{ $message }}</div>@enderror
  @forelse ($eigenschaftgruppen as $gruppe)
    <h3>{{ $gruppe->bezeichnung }}
      @if ($gruppe->pflicht)<span class="muted">· Pflicht</span>@endif
      @if ($gruppe->max1)<span class="muted">· höchstens eine</span>@endif
    </h3>
    <div class="checks">
      @foreach ($gruppe->eigenschaften as $eigenschaft)
        <label><input type="checkbox" name="eigenschaften[]" value="{{ $eigenschaft->id }}" @checked($selectedEigenschaften->contains($eigenschaft->id))> {{ $eigenschaft->bezeichnung }}</label>
      @endforeach
    </div>
  @empty
    <p class="muted">Noch keine Eigenschaften angelegt (Verwaltung → Eigenschaften).</p>
  @endforelse
</div>

<div class="tabpane" id="tab-zusatzfelder">
  <div class="grid">
    @foreach ($zusatzfelder as $feld)
      @include('mitglieder._zusatzfeld', ['feld' => $feld, 'wert' => $zusatzWerte->get($feld->id)])
    @endforeach
  </div>
  @if ($zusatzfelder->isEmpty())<p class="muted">Noch keine Zusatzfelder angelegt (Verwaltung → Zusatzfelder).</p>@endif
</div>

<div class="tabpane" id="tab-vermerke">
  @include('mitglieder._field', ['name' => 'vermerk1', 'label' => 'Vermerk 1', 'type' => 'textarea'])
  @include('mitglieder._field', ['name' => 'vermerk2', 'label' => 'Vermerk 2', 'type' => 'textarea'])
</div>

<script>
  (function () {
    var buttons = document.querySelectorAll('.tabs button');
    function show(name) {
      buttons.forEach(function (b) { b.classList.toggle('active', b.dataset.tab === name); });
      document.querySelectorAll('.tabpane').forEach(function (p) { p.classList.toggle('active', p.id === 'tab-' + name); });
    }
    buttons.forEach(function (b) { b.addEventListener('click', function () { show(b.dataset.tab); }); });
    var first = null;
    document.querySelectorAll('.tabpane').forEach(function (p) {
      if (p.querySelector('.err')) {
        var name = p.id.replace('tab-', '');
        document.querySelector('.tabs button[data-tab="' + name + '"]').classList.add('has-error');
        first = first || name;
      }
    });
    if (first) { show(first); }
  })();
</script>
