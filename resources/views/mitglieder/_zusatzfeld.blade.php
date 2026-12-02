@php
    $column = \App\Enums\Datentyp::column($feld->datentyp);
    $current = $wert?->{$column};
    if ($current instanceof \Carbon\CarbonInterface) {
        $current = $current->format('Y-m-d');
    }
    $value = old("zusatzfelder.{$feld->id}", $current);
    $name = "zusatzfelder[{$feld->id}]";
@endphp
<div>
  @if ($feld->datentyp === \App\Enums\Datentyp::JANEIN)
    <div class="checks">
      <input type="hidden" name="{{ $name }}" value="0">
      <label><input type="checkbox" name="{{ $name }}" value="1" @checked((bool) $value)> {{ $feld->label }}</label>
    </div>
  @else
    <label>{{ $feld->label }}
      <input name="{{ $name }}" value="{{ $value }}"
        @switch($feld->datentyp)
          @case(\App\Enums\Datentyp::DATUM) type="date" @break
          @case(\App\Enums\Datentyp::GANZZAHL) type="number" step="1" @break
          @case(\App\Enums\Datentyp::WAEHRUNG) type="number" step="0.01" @break
          @default type="text" maxlength="{{ $feld->laenge > 0 ? $feld->laenge : 1000 }}"
        @endswitch>
    </label>
  @endif
  @error("zusatzfelder.{$feld->id}")<div class="err">{{ $message }}</div>@enderror
</div>
