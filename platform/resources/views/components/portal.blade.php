@props(['title', 'intro' => null])
{{-- The frame of the learning portal. --}}
@php
    $other = app()->getLocale() === 'ar' ? 'en' : 'ar';
    $file = fn (string $path) => asset($path).'?v='.filemtime(public_path($path));
    $user = auth()->user();
    $unread = $user->student ? $user->notices()->shown()->unread()->count() : 0;
    $links = $user->student ? [
        ['learn', 'home', __('Dashboard'), ['learn']],
        ['learn.courses', 'book', __('My Courses'), ['learn.courses', 'learn.course', 'learn.game']],
        ['learn.lectures', 'play', __('Video Lectures'), ['learn.lectures', 'learn.lecture']],
        ['learn.materials', 'file', __('Study Materials'), ['learn.materials']],
        ['learn.exams', 'check', __('Online Exams'), ['learn.exams', 'learn.exam']],
        ['learn.results', 'award', __('My Results'), ['learn.results', 'learn.attempt']],
        ['learn.progress', 'chart', __('My Progress'), ['learn.progress']],
        ['learn.payments', 'wallet', __('My Payments'), ['learn.payments', 'learn.join']],
        ['learn.announcements', 'megaphone', __('Announcements'), ['learn.announcements', 'learn.announcement']],
        ['learn.notifications', 'bell', __('Notifications'), ['learn.notifications']],
        ['account', 'user', __('My Account'), []],
        ['learn.help', 'chat', __('Help & Support'), ['learn.help', 'learn.help.show']],
    ] : [];
@endphp
<x-page :title="$title" private>
  <x-slot:head>
    <link rel="stylesheet" href="{{ $file('css/learn.css') }}">
    <script src="{{ $file('js/learn.js') }}" defer></script>
  </x-slot:head>
  <a class="skip" href="#main">{{ __('Skip to content') }}</a>
  <header class="site-header">
    <div class="wrap bar">
      <a class="brand" href="{{ $user->student ? route('learn') : $user->homeUrl() }}">
        <img class="brand-emblem" src="{{ asset('assets/logo-emblem.webp') }}" width="300" height="189" alt="">
        <span class="brand-text">
          <img class="brand-name" src="{{ asset('assets/logo-name.webp') }}" width="520" height="79" alt="CENTER JUST">
          <x-slogan/>
        </span>
      </a>
      <div class="actions">
        @if ($links)
          <a class="bell" href="{{ route('learn.notifications') }}" aria-label="{{ $unread ? __('Notifications, :count new', ['count' => $unread]) : __('Notifications') }}"><x-icon name="bell"/>@if ($unread)<span class="count" aria-hidden="true">{{ min($unread, 99) }}</span>@endif</a>
        @endif
        <x-theme/>
        <a class="lang" href="{{ request()->fullUrlWithQuery(['lang' => $other]) }}" lang="{{ $other }}">{{ $other === 'ar' ? 'العربية' : 'English' }}</a>
        <x-my-name class="login"/>
        <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">{{ __('Sign out') }}</button></form>
        @if ($links)
          <button class="menu" id="menu" type="button" aria-controls="nav" aria-expanded="false" aria-label="{{ __('Menu') }}"><x-icon name="menu"/><x-icon name="close"/></button>
        @endif
      </div>
    </div>
  </header>
  <x-my-name class="my-name-line"/>
  <div @class(['portal', 'wrap', 'no-menu' => ! $links])>
    @if ($links)
      <nav id="nav" class="portal-nav" aria-label="{{ __('Learning portal') }}">
        @foreach ($links as [$route, $icon, $label, $active])
          <a href="{{ route($route) }}" @if ($active && request()->routeIs($active)) aria-current="page" @endif><x-icon :name="$icon"/>{{ $label }}@if ($route === 'learn.notifications' && $unread)<span class="count">{{ $unread }}</span>@endif</a>
        @endforeach
        <a class="get-app" href="{{ route('app') }}"><x-icon name="mobile"/>{{ __('CENTER JUST on your phone') }}</a>
        <x-theme/>
        <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">{{ __('Sign out') }}</button></form>
      </nav>
    @endif
    <main id="main">
      @unless ($user->student)
        <p class="notice">{{ __('You are looking at this page as a member of staff. Students with access see the same content.') }} <a class="text-link" href="{{ $user->homeUrl() }}">{{ __('Back to my pages') }}</a></p>
      @endunless
      <div class="portal-title">
        <h1>{{ $title }}</h1>
        @if ($intro)<p>{{ $intro }}</p>@endif
      </div>
      {{ $slot }}
    </main>
  </div>
</x-page>
