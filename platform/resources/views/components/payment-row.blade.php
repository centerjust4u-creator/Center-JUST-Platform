@props(['payment', 'again' => true])
{{-- One payment in a list. "again" offers to send it once more if it was not accepted. --}}
@php
    use App\Enums\PaymentStatus;
    $refused = in_array($payment->status, [PaymentStatus::Rejected, PaymentStatus::Reversed], true);
    $why = $refused ? $payment->decision()?->explanation() : null;
@endphp
<li>
  <x-icon name="wallet"/>
  <div>
    <h3><x-course-title :course="$payment->course"/></h3>
    <p>{{ $payment->received() }} · {{ __('Sent on :date', ['date' => $payment->created_at->timezone(config('app.display_timezone'))->translatedFormat('j F Y')]) }} · {{ __('Transaction number') }} <bdi>{{ $payment->reference }}</bdi></p>
    @if ($why)<p class="why-not" dir="auto">{{ $why }}</p>@endif
    @if ($payment->status === PaymentStatus::Pending)<p>{{ __('We check your payment and send you an email. The course opens after that.') }}</p>@endif
  </div>
  <span class="row-links">
    <strong class="pay-state {{ $payment->status->value }}">{{ $payment->status->getLabel() }}</strong>
    <a class="text-link" href="{{ route('payment.receipt', $payment) }}" target="_blank" rel="noopener">{{ __('Receipt') }}</a>
    @if ($refused && $again)<a class="text-link" href="{{ route('learn.join', $payment->course) }}">{{ __('Send it again') }}</a>@endif
  </span>
</li>
