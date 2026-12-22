@if ($number = \App\Models\Setting::read('whatsapp'))
  <a {{ $attributes }} href="https://wa.me/{{ preg_replace('/\D/', '', $number) }}" target="_blank" rel="noopener">{{ $slot }}<span>{{ __('WhatsApp') }} <bdi dir="ltr">{{ $number }}</bdi></span></a>
@endif
