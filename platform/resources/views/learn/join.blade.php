@php
    use App\Payments\Instapay;
    $day = fn ($date) => $date->translatedFormat('j F Y');
    $ways = array_filter([__('InstaPay address') => Instapay::address(), __('Mobile number') => Instapay::phone()]);
@endphp
<x-portal :title="$course->text('title')" :intro="$enrollment?->isRunning() ? __('Get more time in this course') : __('Join this course')">
  @if ($waiting)
    <p class="notice" role="status">{{ __('You have already sent a payment for this course. We are checking it, and we will send you an email.') }}</p>
    <section class="panel"><ul class="items"><x-payment-row :payment="$waiting"/></ul></section>
  @elseif (! $canPay)
    <section class="panel empty-state">
      <x-icon name="done"/>
      <h2>{{ __('You already have this course') }}</h2>
      <p>{{ $enrollment->isOpen() ? __('It is open for you now. There is nothing to pay.') : __('It opens on :date.', ['date' => $day($enrollment->firstDay())]) }}</p>
      <div class="buttons"><a class="button dark" href="{{ route('learn.courses') }}">{{ __('Open my courses') }}</a></div>
    </section>
  @else
    @error('price')<p class="notice bad" role="alert">{{ $message }}</p>@enderror
    <section class="panel join-price">
      <div>
        <p>{{ __('Price') }}</p>
        <p class="score-number">{{ $course->price() }}</p>
      </div>
      <dl class="facts">
        <dt>{{ __('Subject') }}</dt><dd>{{ $course->subject->text('name') }}</dd>
        @if ($course->instructors->isNotEmpty())<dt>{{ __('Instructor') }}</dt><dd>{{ $course->instructors->map->text('name')->join(__(', ')) }}</dd>@endif
        @if ($course->starts_on)<dt>{{ __('Start date') }}</dt><dd>{{ $day($course->starts_on) }}</dd>@endif
        @if ($course->access_days)<dt>{{ __('Access') }}</dt><dd>{{ __(':count days', ['count' => $course->access_days]) }}</dd>
        @elseif ($course->ends_on)<dt>{{ __('End date') }}</dt><dd>{{ $day($course->ends_on) }}</dd>@endif
        @if ($enrollment?->isRunning())<dt>{{ __('You have it until') }}</dt><dd>{{ $day($enrollment->lastDay()) }}. {{ __('The new days follow after it.') }}</dd>@endif
      </dl>
    </section>

    <section class="panel">
      <h2>{{ __('1. Send the money with InstaPay') }}</h2>
      <p class="lines">{{ __('Transfer exactly :price. Before you confirm, check that InstaPay shows this name:', ['price' => $course->price()]) }} <strong dir="auto">{{ Instapay::name() }}</strong></p>
      <dl class="pay-to">
        @foreach ($ways as $label => $value)
          <div><dt>{{ $label }}</dt><dd><bdi dir="ltr">{{ $value }}</bdi><button type="button" class="copy" data-copy="{{ $value }}" data-done="{{ __('Copied') }}" hidden>{{ __('Copy') }}<span class="sr">: {{ $label }}</span></button></dd></div>
        @endforeach
      </dl>
      @if (Instapay::link())<a class="button gold" href="{{ Instapay::link() }}" target="_blank" rel="noopener noreferrer">{{ __('Open InstaPay') }}</a>@endif
      @if (Instapay::note())<p class="lines pay-note" dir="auto">{{ Instapay::note() }}</p>@endif
    </section>

    <section>
      <form class="pay-form" method="post" action="{{ route('learn.pay', $course) }}" enctype="multipart/form-data" data-busy="{{ __('Sending...') }}">
        @csrf
        <input type="hidden" name="price" value="{{ $course->price_egp }}">
        <div class="wide">
          <h2>{{ __('2. Send us the receipt') }}</h2>
          <p class="note">{{ __('We compare it with our account. The course opens only after we have checked the payment.') }}</p>
        </div>
        @if ($errors->any() && ! $errors->has('receipt'))<p class="notice bad wide">{{ __('Please choose the receipt again before you send the form.') }}</p>@endif
        <x-field name="reference" :label="__('Transaction number')" dir="ltr" autocomplete="off" maxlength="60" :hint="__('InstaPay shows it as the reference number, after the transfer.')" required/>
        <x-field name="receipt" type="file" :label="__('Receipt')" accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf" :hint="__('A screenshot, a photo or a PDF, up to :size MB.', ['size' => $megabytes])" required/>
        <x-field name="study_mode" type="select" :label="__('How would you like to study?')">
          <option value="">{{ __('No preference') }}</option>
          @foreach (\App\Enums\StudyMode::cases() as $mode)
            <option value="{{ $mode->value }}" @selected(old('study_mode') === $mode->value)>{{ $mode->label() }}</option>
          @endforeach
        </x-field>
        <x-field name="message" type="textarea" :label="__('Anything we should know? (optional)')" rows="3" maxlength="5000" wide/>
        <div class="wide buttons">
          <button class="button dark" type="submit">{{ __('Send the payment') }}</button>
          <a class="button plain" href="{{ route('contact', ['course' => $course->slug]) }}">{{ __('Ask a question') }}</a>
        </div>
      </form>
    </section>
  @endif
</x-portal>
