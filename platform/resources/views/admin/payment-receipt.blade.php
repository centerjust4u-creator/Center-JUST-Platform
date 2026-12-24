@php($proof = $getRecord()->proof)
@if ($proof)
  @php($url = route('payment.receipt', $getRecord()))
  <div class="cj-receipt">
    @if ($proof->isPicture())
      <a href="{{ $url }}" target="_blank" rel="noopener"><img src="{{ $url }}" alt="{{ __('Receipt') }}"></a>
    @endif
    <a class="cj-receipt-link" href="{{ $url }}" target="_blank" rel="noopener">{{ $proof->isPicture() ? __('Open the receipt in full size') : __('Open the receipt (PDF)') }}</a>
  </div>
@endif
