<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Saalplan {{ $prunksitzung->name }}</title>
@php
  $m = fn (float|int $v): string => round($v * $faktor, 2).'mm';
  $pt = fn (float|int $v): string => round($v * $faktor, 1).'pt';
@endphp
<style>
  @page { size: {{ $format }} portrait; margin: 0; }
  * { box-sizing: border-box; }
  body { margin: 0; font-family: Arial, Helvetica, sans-serif; background: #e5e7eb; color: #111; }
  .werkzeug { background: #fff; padding: 1rem 1.5rem; border-bottom: 1px solid #d1d5db; }
  .werkzeug h1 { margin: 0 0 .25rem; font-size: 1.2rem; }
  .werkzeug button, .werkzeug a.knopf { padding: .45rem .9rem; border: 1px solid #6b7280; border-radius: 4px; background: #f3f4f6; cursor: pointer; font: inherit; text-decoration: none; color: inherit; }
  .werkzeug .primaer { background: #1f2937; color: #fff; border-color: #1f2937; }
  .hinweis { font-size: .85rem; color: #4b5563; margin: .25rem 0 .75rem; }

  .blatt { width: {{ $format === 'A3' ? 297 : 210 }}mm; height: {{ $format === 'A3' ? 420 : 297 }}mm; margin: 1rem auto; background: #fff; box-shadow: 0 2px 8px #0003; overflow: hidden; padding: {{ $m(5) }}; display: flex; flex-direction: column; }
  .titel { border: {{ $m(.5) }} solid #111; border-right-width: {{ $m(.15) }}; text-align: center; font-size: {{ $pt(14) }}; font-weight: bold; padding: {{ $m(2.5) }} {{ $m(1) }}; }
  .buehne { border: {{ $m(.5) }} double #111; outline: {{ $m(.3) }} solid #111; outline-offset: {{ $m(.6) }}; text-align: center; font-size: {{ $pt(13) }}; font-weight: bold; padding: {{ $m(1.2) }}; margin: {{ $m(3) }} 0 {{ $m(5) }}; }
  /* Die Tischreihen verteilen sich über die Seite: erste oben, letzte am unteren Rand, mittlere dazwischen. */
  .saal { flex: 1; display: flex; flex-direction: column; justify-content: space-between; gap: {{ $m(7) }}; align-items: flex-start; }
  .reihe { display: flex; gap: {{ $m($blockAbstand) }}; }
  .block { display: flex; gap: {{ $m($tischAbstand) }}; align-items: flex-start; }
  .tisch-leer { width: {{ $m($tischBreite) }}; flex: none; }
  .tisch { position: relative; width: {{ $m($tischBreite) }}; flex: none; display: grid; grid-template-columns: 1fr 26% 1fr; font-size: {{ $pt($sitzHoehe * 2.83 * 0.7) }}; }
  .tisch > div { height: {{ $m($sitzHoehe) }}; display: flex; align-items: center; justify-content: center; line-height: 1; }
  .tisch .links { grid-column: 1; border-bottom: {{ $m(.15) }} solid #111; border-right: {{ $m(.35) }} solid #111; }
  .tisch .rechts { grid-column: 3; border-bottom: {{ $m(.15) }} solid #111; border-left: {{ $m(.35) }} solid #111; }
  .tisch .letzte { border-bottom: 0; }
  .tisch > .rahmen { height: auto; grid-column: 1 / -1; border: {{ $m(.35) }} solid #111; pointer-events: none; }
  .tisch > .zusatz { background: #ff0; border: {{ $m(.15) }} solid #111; }
  .tisch > .zusatz.links { grid-column: 1; }
  .tisch > .zusatz.rechts { grid-column: 3; }
  .tisch > .name { height: auto; grid-column: 2; font-weight: bold; color: #f00; font-size: {{ $pt(min($tischBreite * 0.42, 13)) }}; }
  .tisch .name span { writing-mode: vertical-rl; transform: rotate(180deg); white-space: nowrap; }

  @media print {
    body { background: #fff; }
    .werkzeug { display: none; }
    .blatt { margin: 0; box-shadow: none; }
  }
</style>
</head>
<body>
<div class="werkzeug">
  <h1>Saalplan: {{ $prunksitzung->name }}</h1>
  <div class="hinweis">{{ $mitZusatzplaetzen ? 'Mit' : 'Ohne' }} A-Plätze. Beim Drucken: Papier DIN {{ $format }} hochkant, Skalierung 100 % („Tatsächliche Größe“), keine Kopf- und Fußzeilen, keine Ränder.</div>
  <button type="button" class="primaer" onclick="window.print()">Drucken</button>
  <a class="knopf" href="{{ route('prunksitzungen.index') }}">Zurück zur Liste</a>
</div>

@if ($hatStuhlplan)
<div class="blatt">
  <div class="titel">Sitzplatzeinteilung der {{ $prunksitzung->name }} {{ $prunksitzung->datum->format('d.m.Y') }}</div>
  <div class="buehne">BÜHNE</div>
  <div class="saal">
    @foreach ($saalplan as $reihe)
      <div class="reihe">
        @foreach ($reihe as $blockIndex => $block)
          <div class="block">
            @for ($i = count($block); $i < ($blockBreiten[$blockIndex] ?? count($block)); $i++)
              <div class="tisch-leer"></div>
            @endfor
            @foreach ($block as $tisch)
              @php
                $zeilen = max($tisch['links']->count(), $tisch['rechts']->count(), 1);
                $start = 1 + (int) $zeigeVorne;
                $hinten = $start + $zeilen;
                $aktiv = fn ($sitz) => $zeigeVorne || $zeigeHinten ? ($sitz && ! $sitz->istAus() ? $sitz->bezeichnung() : '') : '';
              @endphp
              <div class="tisch" style="grid-template-rows: repeat({{ (int) $zeigeVorne + $zeilen + (int) $zeigeHinten }}, {{ $m($sitzHoehe) }})">
                <div class="rahmen" style="grid-row: {{ $start }} / {{ $hinten }}"></div>
                @foreach (['links', 'rechts'] as $seite)
                  @if ($aktiv($tisch[$seite.'_vorne']) !== '')
                    <div class="zusatz {{ $seite }}" style="grid-row: 1">{{ $aktiv($tisch[$seite.'_vorne']) }}</div>
                  @endif
                  @if ($aktiv($tisch[$seite.'_hinten']) !== '')
                    <div class="zusatz {{ $seite }}" style="grid-row: {{ $hinten }}">{{ $aktiv($tisch[$seite.'_hinten']) }}</div>
                  @endif
                @endforeach
                <div class="name" style="grid-row: {{ $start }} / span {{ $zeilen }}"><span>Tisch {{ $tisch['nummer'] }}</span></div>
                @for ($z = 0; $z < $zeilen; $z++)
                  <div class="links {{ $z === $zeilen - 1 ? 'letzte' : '' }}" style="grid-row: {{ $start + $z }}">{{ $tisch['links'][$z]->platz ?? '' }}</div>
                  <div class="rechts {{ $z === $zeilen - 1 ? 'letzte' : '' }}" style="grid-row: {{ $start + $z }}">{{ $tisch['rechts'][$z]->platz ?? '' }}</div>
                @endfor
              </div>
            @endforeach
          </div>
        @endforeach
      </div>
    @endforeach
  </div>
</div>
@else
  <div class="werkzeug"><div class="hinweis">Keine Plätze vorhanden. Bitte zuerst einen Stuhlplan importieren.</div></div>
@endif
</body>
</html>
