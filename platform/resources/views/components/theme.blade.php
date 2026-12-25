{{-- The button between light and dark. js/theme.js does the work; the style sheet shows the half that fits. --}}
<button {{ $attributes->class('theme') }} type="button"><span class="to-dark" title="{{ __('Dark mode') }}"><x-icon name="moon"/><b>{{ __('Dark mode') }}</b></span><span class="to-light" title="{{ __('Light mode') }}"><x-icon name="sun"/><b>{{ __('Light mode') }}</b></span></button>
