@props(['title' => null, 'description' => null, 'private' => false])
{{-- The outer frame of every page: the website and the learning portal. --}}
@php
    $locale = app()->getLocale();
    $fullTitle = $title ? $title.' | CENTER JUST' : 'CENTER JUST | '.__('Legal Education Center');
    $description ??= __('Specialized legal education for Cairo University English Section Law Students.');
    $file = fn (string $path) => asset($path).'?v='.filemtime(public_path($path));
@endphp
<!doctype html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $fullTitle }}</title>
  <meta name="description" content="{{ $description }}">
  <meta name="theme-color" content="#071b36">
  @if ($private)
    <meta name="robots" content="noindex">
  @else
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $fullTitle }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:image" content="{{ asset('assets/logo-full.webp') }}">
    <link rel="alternate" hreflang="en" href="{{ request()->url() }}?lang=en">
    <link rel="alternate" hreflang="ar" href="{{ request()->url() }}?lang=ar">
  @endif
  <link rel="icon" type="image/png" href="{{ asset('assets/icon.png') }}">
  <link rel="apple-touch-icon" href="{{ asset('assets/icon.png') }}">
  <meta name="apple-mobile-web-app-title" content="CENTER JUST">
  <link rel="manifest" href="{{ $file('manifest.json') }}">
  <script src="{{ $file('js/theme.js') }}"></script>
  <link rel="stylesheet" href="{{ $file('css/site.css') }}">
  {{ $head ?? '' }}
</head>
<body>
{{ $slot }}
  <script src="{{ $file('js/site.js') }}"></script>
</body>
</html>
