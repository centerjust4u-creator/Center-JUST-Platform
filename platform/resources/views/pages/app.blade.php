@php($file = fn (string $path) => asset($path).'?v='.filemtime(public_path($path)))
<x-layout :title="__('CENTER JUST on your phone')" :description="__('Open CENTER JUST from an icon on your phone, like an app.')">
  <x-banner photo="library" :title="__('CENTER JUST on your phone')" :text="__('Open CENTER JUST from an icon on your phone, like an app.')"/>
  <section class="band">
    <div class="wrap get-app-page">
      <div class="app-intro">
        <img src="{{ asset('assets/icon-512.png') }}" width="96" height="96" alt="">
        <div>
          <p>{{ __('It is free and there is nothing to download from an app store. You need to do this only once.') }}</p>
          <button class="button gold" id="install" type="button" hidden>{{ __('Add to my phone now') }}</button>
        </div>
      </div>
      <p class="notice">{{ __('If you opened this page inside Facebook, WhatsApp or another app, first open centerjust.com in Safari on an iPhone, or in Chrome on an Android phone.') }}</p>
      <div class="split">
        <div class="prose">
          <h2>{{ __('iPhone') }}</h2>
          <x-steps :items="[
              __('Open the Share menu') => __('In Safari, press the Share button: a square with an arrow pointing up. If you do not see it, press the three dots beside the address first.'),
              __('Choose “Add to Home Screen”') => __('Move down the list to find it. If you see “Open as Web App”, leave it on.'),
              __('Press “Add”') => __('The CENTER JUST icon is now on your home screen.'),
          ]"/>
        </div>
        <div class="prose">
          <h2>{{ __('Android phone') }}</h2>
          <x-steps :items="[
              __('Open the menu') => __('In Chrome, press the three dots at the top of the screen.'),
              __('Choose “Add to Home screen”') => __('Some phones call it “Install app”.'),
              __('Press “Install” or “Add”') => __('The CENTER JUST icon is now on your home screen.'),
          ]"/>
        </div>
      </div>
      <p class="lead">{{ __('The first time you open it, you may need to sign in again. Choose “Keep me signed in on this device” so that you do not have to do it every time.') }}</p>
    </div>
  </section>
  <script src="{{ $file('js/app.js') }}"></script>
</x-layout>
