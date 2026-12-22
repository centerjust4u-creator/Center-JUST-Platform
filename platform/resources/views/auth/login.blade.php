<x-access :title="__('Student Login')">
  @if (session('status'))
    <p class="notice" role="status">{{ session('status') }}</p>
  @endif
  <form class="main" method="post" action="{{ route('login.store') }}">
    @csrf
    <x-field name="email" type="email" :label="__('Email address')" dir="ltr" autocomplete="username" required autofocus/>
    <x-field name="password" type="password" :label="__('Password')" dir="ltr" autocomplete="current-password" required/>
    <label class="check"><input type="checkbox" name="remember"> {{ __('Keep me signed in on this device') }}</label>
    <button class="button gold" type="submit">{{ __('Sign in') }}</button>
  </form>
  <div class="links">
    <a href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
    <a href="{{ route('register') }}">{{ __('Create an account') }}</a>
  </div>
</x-access>
