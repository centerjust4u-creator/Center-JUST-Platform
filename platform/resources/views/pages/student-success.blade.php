@php
    $help = [
        ['play', 'Lectures', 'Learn each subject step by step, in the center or online.'],
        ['book', 'Study materials', 'Organized materials to follow and revise from.'],
        ['check', 'Exam practice', 'Practise answering questions before the real exam.'],
        ['chat', 'Academic support', 'Ask when a topic is unclear and get guidance.'],
    ];
@endphp
<x-layout :title="__('Student Success')" :description="__('Support during the course, and a clear method for the exam.')">
  <x-banner photo="writing" :title="__('Student Success')" :text="__('Support during the course, and a clear method for the exam.')"/>
  <section class="band">
    <div class="wrap">
      <div class="heading"><h2>{{ __('How we support you') }}</h2></div>
      <div class="help">
        @foreach ($help as [$icon, $title, $text])
          <div><x-icon :name="$icon"/><h3>{{ __($title) }}</h3><p>{{ __($text) }}</p></div>
        @endforeach
      </div>
    </div>
  </section>
  <section class="band white">
    <div class="wrap">
      <div class="heading"><h2>{{ __('Structure a legal answer in four steps') }}</h2><p>{{ __('This method, known as IRAC, is widely used to answer problem questions in English.') }}</p></div>
      <x-steps :items="[
          __('Issue') => __('State the legal question the facts raise.'),
          __('Rule') => __('Give the law that answers it: the article, principle or case.'),
          __('Application') => __('Apply that rule to the facts, one point at a time.'),
          __('Conclusion') => __('Answer the question directly in one or two sentences.'),
      ]"/>
    </div>
  </section>
  <section class="band">
    <div class="wrap split middle">
      <div class="prose">
        <h2>{{ __('Have you studied with us?') }}</h2>
        <p>{{ __("We would like to hear how it went. We publish a student's words only with their permission.") }}</p>
      </div>
      <a class="button dark" href="{{ route('contact', ['topic' => 'story']) }}">{{ __('Share your experience') }}</a>
    </div>
  </section>
  <x-closing :title="__('Start preparing now')" :text="__('Create your account and choose your course.')" :button="__('Register Now')" :href="route('register')"/>
</x-layout>
