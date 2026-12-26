@props(['title', 'title_ar', 'text', 'text_ar'])
{{-- Shown in both languages and without the database, so it still works when something is broken. --}}
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $title }} | CENTER JUST</title>
  <link rel="icon" type="image/png" href="{{ asset('assets/icon.png') }}">
  <script src="{{ asset('js/theme.js') }}"></script>
  <link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>
<body>
  <main class="access">
    <div class="access-card">
      <img src="{{ asset('assets/logo-full.webp') }}" width="640" height="467" alt="CENTER JUST">
      <h1>{{ $title }}</h1>
      <p>{{ $text }}</p>
      <div lang="ar" dir="rtl">
        <p><strong>{{ $title_ar }}</strong><br>{{ $text_ar }}</p>
      </div>
      {{ $slot }}
      <div class="buttons"><a @class(['button', 'gold' => $slot->isEmpty(), 'outline' => $slot->isNotEmpty()]) href="{{ url('/') }}">Home | الرئيسية</a></div>
    </div>
  </main>
</body>
</html>
