<x-portal :title="__('My Payments')">
  @if (session('status') === 'payment-sent')
    <p class="notice" role="status">{{ __('Your payment has reached us. We will check it and send you an email. The course opens after that.') }}</p>
  @endif
  @if ($payments->isEmpty())
    <section class="panel empty-state">
      <x-icon name="wallet"/>
      <h2>{{ __('You have not sent a payment yet') }}</h2>
      <p>{{ __('Choose a course to see its price and how to pay for it.') }}</p>
      <div class="buttons"><a class="button dark" href="{{ route('courses') }}">{{ __('See all courses') }}</a></div>
    </section>
  @else
    @php($newest = $payments->unique('course_id')->modelKeys())
    <section class="panel">
      <ul class="items">
        @foreach ($payments as $payment)<x-payment-row :payment="$payment" :again="in_array($payment->id, $newest, true)"/>@endforeach
      </ul>
    </section>
  @endif
</x-portal>
