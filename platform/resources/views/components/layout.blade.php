@props(['title' => null, 'description' => null, 'private' => false])
@php
    $locale = app()->getLocale();
    $other = $locale === 'ar' ? 'en' : 'ar';
    $links = [
        'home' => __('Home'),
        'about' => __('About Us'),
        'programs' => __('Programs'),
        'courses' => __('Courses'),
        'instructors' => __('Instructors'),
        'student-success' => __('Student Success'),
        'contact' => __('Contact Us'),
    ];
    $isStudent = auth()->user()?->student !== null;
    $switchUrl = request()->isMethod('GET') ? request()->fullUrlWithQuery(['lang' => $other]) : route('home', ['lang' => $other]);
@endphp
<x-page :title="$title" :description="$description" :private="$private">
  <a class="skip" href="#main">{{ __('Skip to content') }}</a>

  <header class="site-header">
    <div @class(['wrap', 'bar', 'signed-in' => auth()->check()])>
      <a class="brand" href="{{ route('home') }}">
        <img class="brand-emblem" src="{{ asset('assets/logo-emblem.webp') }}" width="300" height="189" alt="">
        <span class="brand-text">
          <img class="brand-name" src="{{ asset('assets/logo-name.webp') }}" width="520" height="79" alt="CENTER JUST">
          <x-slogan/>
        </span>
      </a>
      <nav id="nav" aria-label="{{ __('Main menu') }}">
        @foreach ($links as $route => $label)
          <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
        @auth
          @if ($isStudent)<a class="menu-only" href="{{ route('learn') }}">{{ __('My Learning') }}</a>@endif
          <a class="menu-only" href="{{ route('account') }}">{{ __('My Account') }}</a>
          <form class="menu-only" method="post" action="{{ route('logout') }}">@csrf<button type="submit">{{ __('Sign out') }}</button></form>
        @else
          <a class="menu-only" href="{{ route('login') }}">{{ __('Student Login') }}</a>
          <a class="menu-only" href="{{ route('register') }}">{{ __('Register Now') }}</a>
        @endauth
        <x-theme class="menu-only"/>
      </nav>
      <div class="actions">
        <x-theme/>
        <a class="lang" href="{{ $switchUrl }}" lang="{{ $other }}">{{ $other === 'ar' ? 'العربية' : 'English' }}</a>
        @auth
          @if ($isStudent)<a class="login" href="{{ route('learn') }}"><x-icon name="play"/><span>{{ __('My Learning') }}</span></a>@endif
          <x-my-name class="login"/>
          <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">{{ __('Sign out') }}</button></form>
        @else
          <a class="login" href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif><x-icon name="user"/><span>{{ __('Student Login') }}</span></a>
          <a class="button gold" href="{{ route('register') }}">{{ __('Register Now') }}</a>
        @endauth
        <button class="menu" id="menu" type="button" aria-controls="nav" aria-expanded="false" aria-label="{{ __('Menu') }}"><x-icon name="menu"/><x-icon name="close"/></button>
      </div>
    </div>
  </header>
  @auth<x-my-name class="my-name-line"/>@endauth

  <main id="main">
    {{ $slot }}
  </main>

  <footer>
    <div class="wrap footer-grid">
      <div class="footer-logo">
        <img src="{{ asset('assets/logo-full.webp') }}" width="640" height="467" loading="lazy" alt="CENTER JUST {{ __('Legal Education Center') }}">
        <x-slogan/>
      </div>
      <nav aria-label="{{ __('Footer links') }}">
        @foreach ($links as $route => $label)
          <a href="{{ route($route) }}">{{ $label }}</a>
        @endforeach
      </nav>
      <div class="footer-contact">
        @if ($contactEmail)
          <a href="mailto:{{ $contactEmail }}"><bdi>{{ $contactEmail }}</bdi></a>
        @endif
        <x-phone/>
        <x-whatsapp/>
        @guest
          <a href="{{ route('login') }}">{{ __('Student Login') }}</a>
          <a href="{{ route('register') }}">{{ __('Register Now') }}</a>
        @endguest
        <a class="get-app" href="{{ route('app') }}">{{ __('CENTER JUST on your phone') }}</a>
      </div>
    </div>
    <x-social class="wrap"/>
    <div class="wrap legal"><bdi>© {{ now(config('app.display_timezone'))->year }} CENTER JUST</bdi> <span>{{ __('All rights reserved.') }}</span></div>
  </footer>
</x-page>
