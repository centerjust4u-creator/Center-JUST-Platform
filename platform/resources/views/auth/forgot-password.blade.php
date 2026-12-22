<x-access :title="__('Forgot your password?')" :text="__('Enter your email address and we will send you a link to choose a new password.')">
  @if (session('status'))
    <p class="notice" role="status">{{ session('status') }}</p>
  @endif
  <form class="main" method="post" action="{{ route('password.email') }}">
    @csrf
    <x-field name="email" type="email" :label="__('Email address')" dir="ltr" autocomplete="username" required autofocus/>
    <button class="button gold" type="submit">{{ __('Send the link') }}</button>
  </form>
  <div class="links"><a href="{{ route('login') }}">{{ __('Back to sign in') }}</a></div>
</x-access>
