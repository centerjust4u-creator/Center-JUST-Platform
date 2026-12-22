@props(['title' => null, 'description' => null, 'private' => false])
@php
    $locale = app()->getLocale();
    $other = $locale === 'ar' ? 'en' : 'ar';
    $fullTitle = $title ? $title.' | CENTER JUST' : 'CENTER JUST | '.__('Legal Education Center');
    $description ??= __('Specialized legal education for Cairo University English Section Law Students.');
    $file = fn (string $path) => asset($path).'?v='.filemtime(public_path($path));
    $links = [
        'home' => __('Home'),
        'about' => __('About Us'),
        'programs' => __('Programs'),
        'courses' => __('Courses'),
        'instructors' => __('Instructors'),
        'student-success' => __('Student Success'),
        'contact' => __('Contact Us'),
    ];
    $switchUrl = request()->isMethod('GET') ? request()->fullUrlWithQuery(['lang' => $other]) : route('home', ['lang' => $other]);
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
  <link rel="stylesheet" href="{{ $file('css/site.css') }}">
</head>
<body>
  <a class="skip" href="#main">{{ __('Skip to content') }}</a>

  <header class="site-header">
    <div class="wrap bar">
      <a class="brand" href="{{ route('home') }}">
        <img class="brand-emblem" src="{{ asset('assets/logo-emblem.webp') }}" width="300" height="189" alt="">
        <img class="brand-name" src="{{ asset('assets/logo-name.webp') }}" width="520" height="79" alt="CENTER JUST">
      </a>
      <nav id="nav" aria-label="{{ __('Main menu') }}">
        @foreach ($links as $route => $label)
          <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
        @auth
          <a class="menu-only" href="{{ route('account') }}">{{ __('My Account') }}</a>
          <form class="menu-only" method="post" action="{{ route('logout') }}">@csrf<button type="submit">{{ __('Sign out') }}</button></form>
        @else
          <a class="menu-only" href="{{ route('login') }}">{{ __('Student Login') }}</a>
          <a class="menu-only" href="{{ route('register') }}">{{ __('Register Now') }}</a>
        @endauth
      </nav>
      <div class="actions">
        <a class="lang" href="{{ $switchUrl }}" lang="{{ $other }}">{{ $other === 'ar' ? 'العربية' : 'English' }}</a>
        @auth
          <a class="login" href="{{ route('account') }}" @if (request()->routeIs('account')) aria-current="page" @endif><x-icon name="user"/><span>{{ __('My Account') }}</span></a>
          <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">{{ __('Sign out') }}</button></form>
        @else
          <a class="login" href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif><x-icon name="user"/><span>{{ __('Student Login') }}</span></a>
          <a class="button gold" href="{{ route('register') }}">{{ __('Register Now') }}</a>
        @endauth
        <button class="menu" id="menu" type="button" aria-controls="nav" aria-expanded="false" aria-label="{{ __('Menu') }}"><x-icon name="menu"/><x-icon name="close"/></button>
      </div>
    </div>
  </header>

  <main id="main">
    {{ $slot }}
  </main>

  <footer>
    <div class="wrap footer-grid">
      <img src="{{ asset('assets/logo-full.webp') }}" width="640" height="467" loading="lazy" alt="CENTER JUST {{ __('Legal Education Center') }}">
      <nav aria-label="{{ __('Footer links') }}">
        @foreach ($links as $route => $label)
          <a href="{{ route($route) }}">{{ $label }}</a>
        @endforeach
      </nav>
      <div class="footer-contact">
        @if ($contactEmail)
          <a href="mailto:{{ $contactEmail }}"><bdi>{{ $contactEmail }}</bdi></a>
        @endif
        <x-whatsapp/>
        @guest
          <a href="{{ route('login') }}">{{ __('Student Login') }}</a>
          <a href="{{ route('register') }}">{{ __('Register Now') }}</a>
        @endguest
      </div>
    </div>
    <div class="wrap legal"><bdi>© {{ now(config('app.display_timezone'))->year }} CENTER JUST</bdi> <span>{{ __('All rights reserved.') }}</span></div>
  </footer>
  <script src="{{ $file('js/site.js') }}"></script>
</body>
</html>
