@extends('layout')
@section('title', $prunksitzung->name)
@section('content')
<div class="page">
  <h1>{{ $prunksitzung->name }}</h1>
  @if ($hatLogo)<div class="logo-vorschau"><img src="{{ route('prunksitzungen.logo', $prunksitzung) }}" alt="Logo {{ $prunksitzung->name }}"></div>@endif
  <p class="muted">
    {{ $prunksitzung->datum->format('d.m.Y') }} · Einlass {{ $prunksitzung->einlassKurz() }} · Beginn {{ $prunksitzung->beginnKurz() }}
    · Normal {{ \App\Support\Geld::format($prunksitzung->preis_normal) }}, Aktiv {{ \App\Support\Geld::format($prunksitzung->preis_aktiv) }}, Frei {{ \App\Support\Geld::format($prunksitzung->preis_frei) }}
    · <a href="{{ route('prunksitzungen.edit', $prunksitzung) }}">Ändern</a>
  </p>
  @if (session('status'))<div class="ok">{{ session('status') }}</div>@endif
  @foreach ((array) session('importFehler', []) as $fehler)<div class="err">{{ $fehler }}</div>@endforeach


  @if ($hatStuhlplan)
    <h2>Stuhlplan</h2>
    <div class="legende">
      <span>{{ $anzahl }} Plätze:</span>
      @foreach ($statusZaehler as $status => $zahl)
        <span><span class="sitz {{ $status }}"></span>{{ ucfirst($status) }} ({{ $zahl }})</span>
      @endforeach
      @if ($zusatzGesamt > 0)
        <span><span class="sitz aus zusatz"></span>Zusatzplatz aus ({{ $zusatzAus }} von {{ $zusatzGesamt }})</span>
      @endif
    </div>
    <form id="statusForm" class="statusleiste" method="post" action="{{ route('prunksitzungen.stuhlplan.status', $prunksitzung) }}">
      @csrf
      <span><strong id="anzahlGewaehlt">0</strong> Plätze ausgewählt</span>
      <select name="status" aria-label="Neuer Status">
        @foreach (\App\Models\Sitzplatz::STATUS as $key => $label)
          <option value="{{ $key }}" @selected($key === 'reserviert')>{{ $label }}</option>
        @endforeach
      </select>
      <select name="kategorie" id="kategorieAuswahl" aria-label="Kategorie beim Verkauf" title="Ticketkategorie, gilt beim Verkauf">
        @foreach (\App\Models\Sitzplatz::KATEGORIEN as $key => $label)
          <option value="{{ $key }}" @selected($key === \App\Models\Sitzplatz::STANDARD_KATEGORIE)>{{ $label }} ({{ \App\Support\Geld::format($prunksitzung->preisFuer($key)) }})</option>
        @endforeach
      </select>
      <button type="submit" id="statusSetzen" disabled>Status setzen</button>
      <button type="button" id="auswahlLeeren" disabled>Auswahl aufheben</button>
      <span class="muted">Plätze anklicken, Tischnummer wählt den ganzen Tisch. Rote Plätze (z. B. 1A) sind ausgeschaltete Zusatzplätze: mit „Frei“ einschalten, pro Tischseite nur einer. „Verkauft“ legt Plätze mit der gewählten Kategorie in den <a href="{{ route('warenkorb.index') }}">Warenkorb</a> (oranger Rand), der Verkauf gilt erst nach dem Checkout.</span>
    </form>
    @foreach ($errors->get('plaetze') as $fehler)<div class="err">{{ $fehler }}</div>@endforeach
    @foreach ($errors->get('plaetze.*') as $fehlerListe)@foreach ($fehlerListe as $fehler)<div class="err">{{ $fehler }}</div>@endforeach @endforeach
    @error('status')<div class="err">{{ $message }}</div>@enderror
    <div class="saal">
      @foreach ($saalplan as $reihe)
        <div class="saal-reihe">
          @foreach ($reihe as $blockIndex => $block)
            <div class="saal-block">
              @for ($i = count($block); $i < ($blockBreiten[$blockIndex] ?? count($block)); $i++)
                <div class="tisch-leer"></div>
              @endfor
              @foreach ($block as $tisch)
                <div>
                  <div class="tisch-nr" title="Alle Plätze von Tisch {{ $tisch['nummer'] }} auswählen">{{ $tisch['nummer'] }}</div>
                  <div class="tisch">
                    <div class="tisch-sitze">
                      @foreach ([$tisch['links_vorne'], ...$tisch['links']->all(), $tisch['links_hinten']] as $sitz)
                        @if ($sitz) @include('prunksitzungen._sitz', ['sitz' => $sitz]) @endif
                      @endforeach
                    </div>
                    <div class="tisch-balken"></div>
                    <div class="tisch-sitze">
                      @foreach ([$tisch['rechts_vorne'], ...$tisch['rechts']->all(), $tisch['rechts_hinten']] as $sitz)
                        @if ($sitz) @include('prunksitzungen._sitz', ['sitz' => $sitz]) @endif
                      @endforeach
                    </div>
                  </div>
                </div>
              @endforeach
            </div>
          @endforeach
        </div>
      @endforeach
    </div>
    <form method="post" action="{{ route('prunksitzungen.stuhlplan.destroy', $prunksitzung) }}" style="margin-top:1rem"
          onsubmit="return confirm('Den gesamten Stuhlplan ({{ $anzahl }} Plätze) wirklich löschen?')">
      @csrf @method('DELETE')
      <button type="submit" class="danger" style="color:#b91c1c;background:none;border:0;text-decoration:underline;cursor:pointer;padding:0">Stuhlplan löschen</button>
    </form>
  @else
    <p class="muted">Noch kein Stuhlplan importiert. Der Import steht in der <a href="{{ route('prunksitzungen.index') }}">Veranstaltungsliste</a> unter „Stuhlplan importieren“.</p>
  @endif
</div>
<script>
  (function () {
    var form = document.getElementById('statusForm');
    if (!form) { return; }
    var count = document.getElementById('anzahlGewaehlt');
    var setzen = document.getElementById('statusSetzen');
    var leeren = document.getElementById('auswahlLeeren');
    var sitze = document.querySelectorAll('.saal .sitz[data-id]');
    var statusAuswahl = form.querySelector('select[name="status"]');
    var kategorie = document.getElementById('kategorieAuswahl');
    function kategorieUmschalten() { kategorie.disabled = statusAuswahl.value !== 'verkauft'; }
    statusAuswahl.addEventListener('change', kategorieUmschalten);
    kategorieUmschalten();

    function update() {
      var n = document.querySelectorAll('.saal .sitz.gewaehlt').length;
      count.textContent = n;
      setzen.disabled = leeren.disabled = n === 0;
    }
    sitze.forEach(function (sitz) {
      sitz.addEventListener('click', function () { sitz.classList.toggle('gewaehlt'); update(); });
    });
    document.querySelectorAll('.tisch-nr').forEach(function (nr) {
      nr.addEventListener('click', function () {
        var tisch = nr.parentElement.querySelectorAll('.sitz[data-id]:not(.zusatz)');
        var alleGewaehlt = Array.prototype.every.call(tisch, function (s) { return s.classList.contains('gewaehlt'); });
        tisch.forEach(function (s) { s.classList.toggle('gewaehlt', !alleGewaehlt); });
        update();
      });
    });
    leeren.addEventListener('click', function () {
      sitze.forEach(function (s) { s.classList.remove('gewaehlt'); });
      update();
    });
    form.addEventListener('submit', function () {
      form.querySelectorAll('input[name="plaetze[]"]').forEach(function (i) { i.remove(); });
      document.querySelectorAll('.saal .sitz.gewaehlt').forEach(function (s) {
        var input = document.createElement('input');
        input.type = 'hidden'; input.name = 'plaetze[]'; input.value = s.dataset.id;
        form.appendChild(input);
      });
    });
  })();
</script>
@endsection
