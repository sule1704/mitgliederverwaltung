@extends('layout')
@section('title', 'Prunksitzungen')
@section('content')
<div class="page">
  <h1>Prunksitzungen</h1>
  @if (session('status'))<div class="ok">{{ session('status') }}</div>@endif
  @error('datei')<div class="err">{{ $message }}</div>@enderror
  <div class="toolbar"><a class="btn" href="{{ route('prunksitzungen.create') }}">Prunksitzung erzeugen</a></div>
  <table>
    <thead><tr><th>Name</th><th>Datum</th><th>Einlass</th><th>Beginn</th><th>Preise (Normal / Aktiv / Frei)</th><th>Plätze</th><th></th></tr></thead>
    <tbody>
    @forelse ($prunksitzungen as $p)
      <tr>
        <td><a href="{{ route('prunksitzungen.show', $p) }}">{{ $p->name }}</a></td>
        <td>{{ $p->datum->format('d.m.Y') }}</td>
        <td>{{ $p->einlassKurz() }}</td>
        <td>{{ $p->beginnKurz() }}</td>
        <td>{{ \App\Support\Geld::format($p->preis_normal) }} / {{ \App\Support\Geld::format($p->preis_aktiv) }} / {{ \App\Support\Geld::format($p->preis_frei) }}</td>
        <td>{{ $p->sitzplaetze_count ?: '–' }}</td>
        <td class="actions">
          @if ($p->sitzplaetze_count > 0)
            <a href="{{ route('prunksitzungen.show', $p) }}">Stuhlplan</a>
            <button type="button" class="import-open" data-action="{{ route('prunksitzungen.stuhlplan.import', $p) }}" data-name="{{ $p->name }}" data-count="{{ $p->sitzplaetze_count }}">Importieren</button>
          @else
            <button type="button" class="import-open" data-action="{{ route('prunksitzungen.stuhlplan.import', $p) }}" data-name="{{ $p->name }}" data-count="0">Stuhlplan importieren</button>
          @endif
          <a href="{{ route('prunksitzungen.edit', $p) }}">Ändern</a>
          @if ($p->sitzplaetze_count > 0)
            <a href="{{ route('prunksitzungen.etiketten', $p) }}" target="_blank" rel="noopener">Platzetiketten drucken</a>
            <a href="{{ route('prunksitzungen.tischetiketten', $p) }}" target="_blank" rel="noopener">Tischetiketten drucken</a>
            <button type="button" class="saalplan-open" data-action="{{ route('prunksitzungen.saalplan', $p) }}" data-name="{{ $p->name }}">Saalplan drucken</button>
          @endif
          <form method="post" action="{{ route('prunksitzungen.destroy', $p) }}"
                onsubmit="return confirm('{{ e($p->name) }} wirklich löschen? Der Stuhlplan geht dabei verloren.')">
            @csrf @method('DELETE')
            <button type="submit" class="danger">Löschen</button>
          </form>
        </td>
      </tr>
    @empty
      <tr><td colspan="7" class="muted">Noch keine Prunksitzung angelegt.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
<dialog id="importDialog" class="dialog">
  <form method="post" enctype="multipart/form-data" id="importForm">
    @csrf
    <h2 id="importTitel">Stuhlplan importieren</h2>
    <div class="muted">Excel (.xlsx) oder LibreOffice (.ods) mit Spalte „Platz“ im Format „Tisch 1, Platz 2“ (optional Status, Kategorie, Ticket-ID). Die Zusatzplätze (z. B. 1A) werden automatisch ausgeschaltet angelegt.</div>
    <div class="err" id="importWarnung" hidden>Der vorhandene Stuhlplan mit <span id="importAnzahl"></span> Plätzen wird ersetzt, auch alle Statusänderungen und Zusatzplätze.</div>
    <label>Datei<input type="file" name="datei" accept=".xlsx,.ods" required></label>
    <div class="dialog-aktionen">
      <button type="submit">Importieren</button>
      <button type="button" id="importAbbrechen">Abbrechen</button>
    </div>
  </form>
</dialog>
<dialog id="saalplanDialog" class="dialog">
  <form method="get" target="_blank" id="saalplanForm">
    <h2 id="saalplanTitel">Saalplan drucken</h2>
    <div class="auswahlgruppe">Papierformat (Hochformat)</div>
    <label class="auswahl"><input type="radio" name="format" value="a4" checked> DIN A4</label>
    <label class="auswahl"><input type="radio" name="format" value="a3"> DIN A3</label>
    <div class="auswahlgruppe">Zusatzplätze</div>
    <label class="auswahl"><input type="radio" name="a_plaetze" value="0" checked> Ohne A-Plätze</label>
    <label class="auswahl"><input type="radio" name="a_plaetze" value="1"> Mit A-Plätzen (eingeschaltete Zusatzplätze)</label>
    <div class="dialog-aktionen">
      <button type="submit">Drucken</button>
      <button type="button" id="saalplanAbbrechen">Abbrechen</button>
    </div>
  </form>
</dialog>
<script>
  (function () {
    var saalDialog = document.getElementById('saalplanDialog');
    var saalForm = document.getElementById('saalplanForm');
    document.querySelectorAll('.saalplan-open').forEach(function (knopf) {
      knopf.addEventListener('click', function () {
        saalForm.action = knopf.dataset.action;
        saalForm.reset();
        document.getElementById('saalplanTitel').textContent = 'Saalplan drucken: ' + knopf.dataset.name;
        saalDialog.showModal();
      });
    });
    saalForm.addEventListener('submit', function () { saalDialog.close(); });
    document.getElementById('saalplanAbbrechen').addEventListener('click', function () { saalDialog.close(); });
    var dialog = document.getElementById('importDialog');
    var form = document.getElementById('importForm');
    document.querySelectorAll('.import-open').forEach(function (knopf) {
      knopf.addEventListener('click', function () {
        var anzahl = parseInt(knopf.dataset.count, 10) || 0;
        form.action = knopf.dataset.action;
        form.reset();
        document.getElementById('importTitel').textContent = 'Stuhlplan importieren: ' + knopf.dataset.name;
        document.getElementById('importAnzahl').textContent = anzahl;
        document.getElementById('importWarnung').hidden = anzahl === 0;
        dialog.showModal();
      });
    });
    document.getElementById('importAbbrechen').addEventListener('click', function () { dialog.close(); });
  })();
</script>
@endsection
