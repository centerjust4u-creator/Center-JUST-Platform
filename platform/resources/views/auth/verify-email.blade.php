<x-access :title="__('Confirm your email address')" :text="__('We sent a link to :email. Open it to finish creating your account.', ['email' => auth()->user()->email])">
  @if (session('status') === \Laravel\Fortify\Fortify::VERIFICATION_LINK_SENT)
    <p class="notice" role="status">{{ __('A new link is on its way.') }}</p>
  @endif
  <p>{{ __('It can take a few minutes. Please also look in your spam folder.') }}</p>
  <form class="main" method="post" action="{{ route('verification.send') }}">
    @csrf
    <button class="button gold" type="submit">{{ __('Send the link again') }}</button>
  </form>
  <div class="links">
    <a href="{{ route('contact') }}">{{ __('Contact Us') }}</a>
    <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">{{ __('Sign out') }}</button></form>
  </div>
</x-access>
