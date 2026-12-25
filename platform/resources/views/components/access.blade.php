@props(['title', 'text' => null, 'wide' => false])
{{-- The sign-in, registration and password pages. --}}
<x-layout :title="$title" private>
  <section class="access">
    <div @class(['access-card', 'wide-card' => $wide])>
      <img src="{{ asset('assets/logo-full.webp') }}" width="640" height="467" alt="CENTER JUST {{ __('Legal Education Center') }}">
      <x-slogan/>
      <h1>{{ $title }}</h1>
      @if ($text)<p>{{ $text }}</p>@endif
      {{ $slot }}
    </div>
  </section>
</x-layout>
