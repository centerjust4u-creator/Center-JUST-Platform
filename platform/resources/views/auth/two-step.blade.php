<x-access :title="__('Enter the code from your phone')" :text="__('Open your authenticator app and type the 6 digits it shows for CENTER JUST.')">
  <form class="main" method="post" action="{{ route('two-factor.login.store') }}">
    @csrf
    <x-field name="code" :label="__('Code')" dir="ltr" inputmode="numeric" autocomplete="one-time-code" maxlength="10" autofocus/>
    <button class="button gold" type="submit">{{ __('Sign in') }}</button>
  </form>
  <form class="main" method="post" action="{{ route('two-factor.login.store') }}">
    @csrf
    <x-field name="recovery_code" :label="__('No phone at hand? Use one of your recovery codes')" dir="ltr" autocomplete="off" maxlength="50"/>
    <button class="button gold" type="submit">{{ __('Sign in with a recovery code') }}</button>
  </form>
</x-access>
