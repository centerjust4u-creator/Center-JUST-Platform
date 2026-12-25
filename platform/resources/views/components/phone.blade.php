@if ($number = \App\Models\Setting::read('whatsapp'))
  <a {{ $attributes }} href="tel:+{{ preg_replace('/\D/', '', $number) }}">{{ $slot }}<span>{{ __('Call') }} <bdi dir="ltr">{{ $number }}</bdi></span></a>
@endif
