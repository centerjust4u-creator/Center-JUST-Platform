<x-access :title="__('Choose a new password')">
  <form class="main" method="post" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $request->route('token') }}">
    <x-field name="email" type="email" :label="__('Email address')" :value="$request->query('email')" dir="ltr" autocomplete="username" required/>
    <x-field name="password" type="password" :label="__('New password')" dir="ltr" autocomplete="new-password" minlength="10" :hint="__('At least 10 characters.')" required/>
    <x-field name="password_confirmation" type="password" :label="__('The same password again')" dir="ltr" autocomplete="new-password" required/>
    <button class="button gold" type="submit">{{ __('Save new password') }}</button>
  </form>
</x-access>
