@extends('layout')
@section('title', 'Mitglieder')
@section('content')
<div class="page">
  <h1>Mitglieder</h1>
  @if (session('status'))<div class="ok">{{ session('status') }}</div>@endif
  @php
    $sortLink = fn (string $spalte, string $titel) => '<a href="'.e(route('mitglieder.index', array_filter([
        'q' => $suche, 'status' => $status,
        'sort' => $spalte, 'dir' => ($sort === $spalte && $richtung === 'asc') ? 'desc' : 'asc',
    ]))).'">'.e($titel).($sort === $spalte ? ($richtung === 'asc' ? ' ▲' : ' ▼') : '').'</a>';
  @endphp
  <form class="filter" method="get" action="{{ route('mitglieder.index') }}">
    <input type="hidden" name="sort" value="{{ $sort }}">
    <input type="hidden" name="dir" value="{{ $richtung }}">
    <label>Suche<input name="q" value="{{ $suche }}" placeholder="Name, Ort, E-Mail, Nr."></label>
    <label>Status
      <select name="status">
        <option value="aktiv" @selected($status === 'aktiv')>Aktive</option>
        <option value="ausgetreten" @selected($status === 'ausgetreten')>Ausgetreten</option>
        <option value="alle" @selected($status === 'alle')>Alle</option>
      </select>
    </label>
    <button type="submit">Filtern</button>
    @can('mitglieder-bearbeiten')<a class="btn" href="{{ route('mitglieder.create') }}">Mitglied anlegen</a>@endcan
    <a class="btn" href="{{ route('mitglieder.export', array_filter(['q' => $suche, 'status' => $status, 'sort' => $sort, 'dir' => $richtung])) }}">CSV exportieren</a>
  </form>
  <p class="muted">{{ $mitglieder->total() }} Treffer</p>
  <table>
    <thead><tr>
      <th>{!! $sortLink('id', 'Nr.') !!}</th>
      <th>{!! $sortLink('name', 'Name') !!}</th>
      <th>{!! $sortLink('ort', 'Ort') !!}</th>
      <th>{!! $sortLink('email', 'E-Mail') !!}</th>
      <th>{!! $sortLink('beitragsgruppe', 'Beitragsgruppe') !!}</th>
      <th>{!! $sortLink('eintritt', 'Eintritt') !!}</th>
      <th>{!! $sortLink('austritt', 'Austritt') !!}</th>
    </tr></thead>
    <tbody>
    @forelse ($mitglieder as $m)
      <tr>
        <td>{{ $m->id }}</td>
        <td>@can('mitglieder-bearbeiten')<a href="{{ route('mitglieder.edit', $m) }}">{{ $m->voller_name }}</a>@else{{ $m->voller_name }}@endcan</td>
        <td>{{ $m->plz }} {{ $m->ort }}</td>
        <td>{{ $m->email }}</td>
        <td>{{ $m->beitragsgruppe?->bezeichnung }}</td>
        <td>{{ $m->eintritt?->format('d.m.Y') }}</td>
        <td>{{ $m->austritt?->format('d.m.Y') }}</td>
      </tr>
    @empty
      <tr><td colspan="7" class="muted">Keine Mitglieder gefunden.</td></tr>
    @endforelse
    </tbody>
  </table>
  <div class="pager">{{ $mitglieder->links() }}</div>
</div>
@endsection
