@if (\App\Payments\Instapay::isReady())
  <x-steps :items="[
      __('Create your account') => __('Enter your details and confirm your email address.'),
      __('Choose your course') => __('See its price and dates, and what you will study.'),
      __('Pay with InstaPay') => __('Send us the receipt. Your course opens when we have checked the payment.'),
  ]"/>
@else
  <x-steps :items="[
      __('Create your account') => __('Enter your details and confirm your email address.'),
      __('Choose your course') => __('Pick the subject you need and ask for a place.'),
      __('Confirm your place') => __('We reply to confirm the dates, the price and your place.'),
  ]"/>
@endif
