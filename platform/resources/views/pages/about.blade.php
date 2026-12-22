<x-layout :title="__('About Us')" :description="__('A legal education center for English Section law students.')">
  <x-banner photo="library" :title="__('About CENTER JUST')" :text="__('A legal education center for English Section law students.')"/>
  <section class="band">
    <div class="wrap split">
      <div class="prose">
        <h2>{{ __('A clearer path through the study of law') }}</h2>
        <p>{{ __('CENTER JUST helps students of the English Section at the Faculty of Law, Cairo University. We take complex legal subjects and teach them through organized courses, clear study materials and steady academic support.') }}</p>
        <p>{{ __('Our courses follow the four academic years, so you can go straight to what you are studying now. You can learn in the center or online.') }}</p>
        <p class="motto">{{ __('Knowledge is the foundation of justice.') }}</p>
      </div>
      <img class="framed" src="{{ asset('assets/writing.webp') }}" width="1500" height="649" loading="lazy" alt="{{ __('A hand writing study notes') }}">
    </div>
  </section>
  <section class="band white">
    <div class="wrap why">
      <h2>{{ __('What you can expect from us') }}</h2>
      <x-why-list/>
    </div>
  </section>
  <x-closing :title="__('Find your courses')" :text="__('See the subjects for your academic year.')" :button="__('Explore Our Courses')" :href="route('courses')"/>
</x-layout>
