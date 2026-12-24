@php
    $on = $user->hasEnabledTwoFactorAuthentication();
    $started = ! $on && $user->two_factor_secret !== null;
@endphp
<x-layout :title="__('Two-step sign-in')" private>
  <x-banner photo="library" :title="__('Two-step sign-in')" :text="__('Signing in needs your password and a code from your phone. A stolen password alone then opens nothing.')"/>
  <div class="band">
    <div class="wrap two-step">
      @if ($on)
        <p class="notice" role="status">{{ __('Two-step sign-in is on.') }}</p>
        <section>
          <h2>{{ __('Your recovery codes') }}</h2>
          <p>{{ __('Write these codes on paper or print this page, and keep them somewhere safe, not on your phone. If you lose your phone, each code lets you in once.') }}</p>
          <ul class="codes" dir="ltr">@foreach ($user->recoveryCodes() as $code)<li>{{ $code }}</li>@endforeach</ul>
          <form class="plain" method="post" action="{{ route('two-factor.regenerate-recovery-codes') }}">@csrf<button class="button dark" type="submit">{{ __('Make new codes') }}</button></form>
          <p class="note">{{ __('New codes replace the old ones.') }}</p>
        </section>
        <section>
          <h2>{{ __('New phone, or no longer wanted') }}</h2>
          <p>{{ __('Turn it off here. For a new phone, turn it on again afterwards.') }}</p>
          <form class="plain" method="post" action="{{ route('two-factor.disable') }}">@csrf @method('delete')<button class="button dark" type="submit">{{ __('Turn it off') }}</button></form>
        </section>
      @elseif ($started)
        <section>
          <h2>{{ __('1. Install an authenticator app') }}</h2>
          <p>{{ __('On your phone, install Google Authenticator or Microsoft Authenticator. Both are free.') }}</p>
        </section>
        <section>
          <h2>{{ __('2. Add CENTER JUST to it') }}</h2>
          <p>{{ __('In the app press +, choose to scan a QR code, and point the phone at this picture.') }}</p>
          <div class="qr" role="img" aria-label="{{ __('QR code') }}">{{ new \Illuminate\Support\HtmlString($user->twoFactorQrCodeSvg()) }}</div>
          <p>{{ __('Are you reading this on the same phone? Then choose to enter a key, and copy this one:') }}</p>
          <p class="key" dir="ltr">{{ implode(' ', str_split(\Laravel\Fortify\Fortify::currentEncrypter()->decrypt($user->two_factor_secret), 4)) }}</p>
        </section>
        <section>
          <h2>{{ __('3. Type the code the app shows') }}</h2>
          <form class="single" method="post" action="{{ route('two-factor.confirm') }}">
            @csrf
            <x-field name="code" bag="confirmTwoFactorAuthentication" :label="__('Code')" dir="ltr" inputmode="numeric" autocomplete="one-time-code" maxlength="10" :hint="__('6 digits. They change every 30 seconds.')" required/>
            <button class="button dark" type="submit">{{ __('Turn it on') }}</button>
          </form>
          <form class="plain" method="post" action="{{ route('two-factor.disable') }}">@csrf @method('delete')<button class="text-link" type="submit">{{ __('Cancel') }}</button></form>
        </section>
      @else
        <section>
          <h2>{{ __('It is off now') }}</h2>
          <p>{{ __('You need your phone and about three minutes. We guide you step by step.') }}</p>
          <form class="plain" method="post" action="{{ route('two-factor.enable') }}">@csrf<button class="button dark" type="submit">{{ __('Begin') }}</button></form>
        </section>
      @endif
      <p><a class="text-link" href="{{ route('account') }}">{{ __('Back to my account') }}</a></p>
    </div>
  </div>
</x-layout>
