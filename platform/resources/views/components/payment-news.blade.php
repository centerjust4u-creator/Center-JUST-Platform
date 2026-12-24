@props(['payments'])
{{-- Payments the student is waiting for, or has to send again. --}}
@if ($payments->isNotEmpty())
  <section class="panel">
    <div class="section-head"><h2>{{ __('Your payments') }}</h2><a class="text-link" href="{{ route('learn.payments') }}">{{ __('See all') }}</a></div>
    <ul class="items">
      @foreach ($payments as $payment)<x-payment-row :payment="$payment"/>@endforeach
    </ul>
  </section>
@endif
