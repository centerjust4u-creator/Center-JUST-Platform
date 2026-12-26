<x-layout :title="__('Contact Us')" :description="__('Ask about courses, instructors, dates or prices.')">
  <x-banner photo="campus" :title="__('Contact Us')" :text="__('Ask about courses, instructors, dates or prices.')"/>
  <section class="band">
    <div class="wrap split form-split">
      <div class="prose">
        <h2>{{ __('Send us a message') }}</h2>
        @if ($contactEmail = \App\Models\Setting::read('contact_email'))
          <p>{{ __('Tell us your year and subject so we can give you a useful answer. You can also write to us directly:') }}</p>
          <a class="mail" href="mailto:{{ $contactEmail }}"><x-icon name="mail"/><bdi>{{ $contactEmail }}</bdi></a>
        @endif
        <x-phone class="mail"><x-icon name="phone"/></x-phone>
        <x-whatsapp class="mail"><x-icon name="chat"/></x-whatsapp>
        <x-social/>
        <p>{{ __('Ready to join a course?') }}</p>
        <a class="text-link" href="{{ route('register') }}">{{ __('Go to registration') }}</a>
      </div>
      <div>
        @if (session('status') === 'message-sent')
          <p class="notice" role="status">{{ __('Thank you. Your message has reached us and we will reply to you.') }}</p>
        @endif
        <form method="post" action="{{ route('contact.store') }}">
          @csrf
          <x-field name="name" :label="__('Full name')" :value="auth()->user()?->name" autocomplete="name" maxlength="255" required/>
          <x-field name="phone" type="tel" :label="__('Phone number')" :value="auth()->user()?->phone" dir="ltr" autocomplete="tel" required/>
          <x-field name="email" type="email" :label="__('Email address')" :value="auth()->user()?->email" dir="ltr" autocomplete="email" maxlength="255" wide required/>
          <x-field name="topic" type="select" :label="__('What is it about?')">
            @foreach (\App\Enums\InquiryTopic::forContactForm() as $option)
              <option value="{{ $option->value }}" @selected(old('topic', $topic?->value) === $option->value)>{{ $option->label() }}</option>
            @endforeach
          </x-field>
          <x-field name="academic_year_id" type="select" :label="__('Academic year (optional)')"><x-year-options :years="$years" :selected="$year?->id"/></x-field>
          <x-field name="course_id" type="select" :label="__('Course (optional)')" wide><x-course-options :courses="$courses" :selected="$course?->id" :empty="__('Not sure yet')"/></x-field>
          <x-field name="message" type="textarea" :label="__('Your message')" rows="5" maxlength="5000" wide required/>
          <div class="wide"><button class="button dark" type="submit">{{ __('Send message') }}</button></div>
        </form>
      </div>
    </div>
  </section>
</x-layout>
