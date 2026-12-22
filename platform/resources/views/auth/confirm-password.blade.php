<x-access :title="__('Enter your password to continue')">
  <form class="main" method="post" action="{{ route('password.confirm.store') }}">
    @csrf
    <x-field name="password" type="password" :label="__('Password')" dir="ltr" autocomplete="current-password" required autofocus/>
    <button class="button gold" type="submit">{{ __('Continue') }}</button>
  </form>
</x-access>
