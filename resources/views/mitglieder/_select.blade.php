@php($current = old($name, $mitglied->{$name}))
<div>
  <label>{{ $label }}
    <select name="{{ $name }}" @if (! empty($required)) required @endif>
      @unless (! empty($required))<option value=""></option>@endunless
      @foreach ($options as $key => $text)
        <option value="{{ $key }}" @selected((string) $current === (string) $key)>{{ $text }}</option>
      @endforeach
    </select>
  </label>
  @error($name)<div class="err">{{ $message }}</div>@enderror
</div>
