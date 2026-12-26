@props(['name', 'label', 'id' => null, 'type' => 'text', 'value' => null, 'wide' => false, 'bag' => 'default', 'hint' => null])
{{-- A labelled input with its error message. Give a slot to use another control, such as a select. --}}
@php
    $id ??= $name;
    $error = $errors->getBag($bag)->first($name);
    // Only the form that was just sent gets the visitor's earlier answers back.
    $kept = $errors->getBag($bag)->any() && $type !== 'password' ? old($name, $value) : $value;
    $about = trim(($hint ? "$id-hint " : '').($error ? "$id-error" : ''));
@endphp
<div @class(['field', 'wide' => $wide])>
  <label for="{{ $id }}">{{ $label }}</label>
  @if ($type === 'select')
    <select id="{{ $id }}" name="{{ $name }}" {{ $attributes }} @if ($error) aria-invalid="true" @endif @if ($about) aria-describedby="{{ $about }}" @endif>{{ $slot }}</select>
  @elseif ($type === 'textarea')
    <textarea id="{{ $id }}" name="{{ $name }}" {{ $attributes }} @if ($error) aria-invalid="true" @endif @if ($about) aria-describedby="{{ $about }}" @endif>{{ $kept }}</textarea>
  @else
    @if ($type === 'password')<div class="password">@endif
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $kept }}" {{ $attributes }} @if ($error) aria-invalid="true" @endif @if ($about) aria-describedby="{{ $about }}" @endif>
    @if ($type === 'password')
      {{-- site.js brings this button to life; without JavaScript it stays hidden. --}}
      <button class="reveal" type="button" aria-controls="{{ $id }}" aria-pressed="false" aria-label="{{ __('Show password') }}" title="{{ __('Show password') }}" data-hide="{{ __('Hide password') }}" hidden><x-icon name="eye"/><x-icon name="eye-off"/></button>
    </div>
    @endif
  @endif
  @if ($hint)<p class="hint" id="{{ $id }}-hint">{{ $hint }}</p>@endif
  @if ($error)<p class="error" id="{{ $id }}-error">{{ $error }}</p>@endif
</div>
