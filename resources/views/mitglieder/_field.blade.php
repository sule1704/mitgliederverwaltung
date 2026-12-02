@php
    $type = $type ?? 'text';
    $raw = $mitglied->{$name};
    $value = old($name, $raw instanceof \Carbon\CarbonInterface ? $raw->format('Y-m-d') : $raw);
@endphp
<div class="{{ $class ?? '' }}">
  <label>{{ $label }}
    @if ($type === 'textarea')
      <textarea name="{{ $name }}" maxlength="{{ $max ?? 2000 }}">{{ $value }}</textarea>
    @else
      <input type="{{ $type }}" name="{{ $name }}" value="{{ $value }}"
             @if (! empty($required)) required @endif @if (! empty($max)) maxlength="{{ $max }}" @endif
             @if (! empty($step)) step="{{ $step }}" @endif>
    @endif
  </label>
  @error($name)<div class="err">{{ $message }}</div>@enderror
</div>
