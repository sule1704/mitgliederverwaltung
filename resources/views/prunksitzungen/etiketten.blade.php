<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $titel }} {{ $prunksitzung->name }}</title>
<style>
  @page { size: A4 portrait; margin: 0; }
  * { box-sizing: border-box; }
  body { margin: 0; font-family: Arial, Helvetica, sans-serif; background: #e5e7eb; color: #111; }
  .werkzeug { background: #fff; padding: 1rem 1.5rem; border-bottom: 1px solid #d1d5db; }
  .werkzeug h1 { margin: 0 0 .25rem; font-size: 1.2rem; }
  .werkzeug form { display: flex; gap: 1rem; flex-wrap: wrap; align-items: end; margin: .75rem 0; }
  .werkzeug label { font-size: .8rem; display: block; }
  .werkzeug input { width: 6.5rem; padding: .3rem; display: block; margin-top: .15rem; }
  .werkzeug button, .werkzeug a.knopf { padding: .45rem .9rem; border: 1px solid #6b7280; border-radius: 4px; background: #f3f4f6; cursor: pointer; font: inherit; text-decoration: none; color: inherit; }
  .werkzeug .primaer { background: #1f2937; color: #fff; border-color: #1f2937; }
  .hinweis { font-size: .85rem; color: #4b5563; margin: .25rem 0; }
  .warnung { font-size: .85rem; color: #b91c1c; margin: .25rem 0; font-weight: bold; }

  .blatt { width: 210mm; height: 297mm; margin: 1rem auto; background: #fff; box-shadow: 0 2px 8px #0003; overflow: hidden; break-after: page; page-break-after: always;
    display: grid; grid-template-columns: repeat({{ $spalten }}, {{ $breite }}mm); grid-auto-rows: {{ $hoehe }}mm; column-gap: {{ $abstandHorizontal }}mm; row-gap: {{ $abstandVertikal }}mm; align-content: start;
    padding: {{ $randOben }}mm 0 0 {{ $randLinks }}mm; }
  .blatt:last-of-type { break-after: auto; page-break-after: auto; }
  .etikett { width: {{ $breite }}mm; height: {{ $hoehe }}mm; padding: 1.5mm 2mm; overflow: hidden; display: flex; flex-direction: column; justify-content: center; text-align: center; outline: 1px dashed #d1d5db; outline-offset: -1px; }
  .etikett.leer { outline-style: dotted; }
  .etikett .veranstaltung { font-size: 6pt; color: #555; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .etikett .tisch { font-size: 11pt; line-height: 1.15; }
  .etikett .platz { font-size: 19pt; line-height: 1.1; font-weight: bold; }
  .etikett .tischnummer { font-size: 30pt; line-height: 1.15; font-weight: bold; }

  @media print {
    body { background: #fff; }
    .werkzeug { display: none; }
    .blatt { margin: 0; box-shadow: none; }
    .etikett { outline: none; }
  }
</style>
</head>
<body>
<div class="werkzeug">
  <h1>{{ $titel }}: {{ $prunksitzung->name }}</h1>
  <div class="hinweis">
    {{ $anzahl }} Etiketten
    @if ($anzahlZusatz > 0)(davon {{ $anzahlZusatz }} verkaufte Zusatzplätze)@endif
    auf {{ count($boegen) }} {{ count($boegen) === 1 ? 'Bogen' : 'Bögen' }}
    · {{ $spalten }} × {{ $reihen }} Etiketten je Bogen ({{ $bogenName }}),
    @if ($art === 'tisch') je Tisch {{ \App\Support\Tischetiketten::ETIKETTEN_JE_TISCH }} Etiketten. @else je Tisch erst die linke, dann die rechte Seite. @endif
  </div>
  @if ($reihen < $wunschReihen)
    <div class="warnung">Mit {{ number_format($hoehe, 1, ',', '') }} mm Etikettenhöhe passen nur {{ $reihen }} statt {{ $wunschReihen }} Reihen auf ein A4-Blatt (297 mm).
      Für {{ $wunschReihen }} Reihen darf ein Etikett mit diesem Rand höchstens {{ number_format($maxHoehe, 2, ',', '') }} mm hoch sein.</div>
  @endif
  @unless ($passtBreite)
    <div class="warnung">Die Etiketten sind mit diesem Rand breiter als ein A4-Blatt (210 mm).</div>
  @endunless
  <form method="get" action="{{ route($formularRoute, $prunksitzung) }}">
    <label>Breite (mm)<input name="breite" value="{{ $breite }}" inputmode="decimal"></label>
    <label>Höhe (mm)<input name="hoehe" value="{{ $hoehe }}" inputmode="decimal"></label>
    <label>Abstand Spalten (mm)<input name="abstand_horizontal" value="{{ $abstandHorizontal }}" inputmode="decimal"></label>
    <label>Abstand Reihen (mm)<input name="abstand_vertikal" value="{{ $abstandVertikal }}" inputmode="decimal"></label>
    <label>Rand links (mm)<input name="rand_links" value="{{ $randLinks }}" inputmode="decimal"></label>
    <label>Rand oben (mm)<input name="rand_oben" value="{{ $randOben }}" inputmode="decimal"></label>
    <label>Etiketten überspringen<input name="ueberspringen" type="number" min="0" max="{{ $spalten * $wunschReihen - 1 }}" value="{{ $ueberspringen }}"></label>
    <button type="submit">Übernehmen</button>
    <button type="button" class="primaer" onclick="window.print()">Drucken</button>
    <a class="knopf" href="{{ route('prunksitzungen.index') }}">Zurück zur Liste</a>
  </form>
  <div class="hinweis">Beim Drucken: Papier DIN A4, Skalierung 100 % („Tatsächliche Größe“), keine Kopf- und Fußzeilen, keine Ränder. „Etiketten überspringen“ nutzt einen angebrochenen Bogen weiter.</div>
</div>

@forelse ($boegen as $bogen)
  <div class="blatt">
    @foreach ($bogen as $etikett)
      @if ($etikett === null)
        <div class="etikett leer"></div>
      @else
        <div class="etikett {{ ($etikett['zusatz'] ?? false) ? 'zusatz' : '' }}">
          <div class="veranstaltung">{{ $prunksitzung->name }}</div>
          @if ($art === 'tisch')
            <div class="tischnummer">Tisch {{ $etikett['tisch'] }}</div>
          @else
            <div class="tisch">Tisch {{ $etikett['tisch'] }}</div>
            <div class="platz">Platz {{ $etikett['platz'] }}</div>
          @endif
        </div>
      @endif
    @endforeach
  </div>
@empty
  <div class="werkzeug"><div class="hinweis">{{ $art === 'tisch' ? 'Keine Tische vorhanden' : 'Keine Plätze vorhanden' }}. Bitte zuerst einen Stuhlplan importieren.</div></div>
@endforelse
</body>
</html>
