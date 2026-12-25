<x-layout>
  <section class="hero">
    <div class="hero-photo">
      <picture>
        <source media="(max-width:900px)" srcset="{{ asset('assets/banner-phone.webp') }}" width="1000" height="800">
        <img src="{{ asset('assets/banner.webp') }}" width="2200" height="1150" alt="{{ __('Cairo University, the Houses of Parliament in London and the Constitution of the United States') }}">
      </picture>
    </div>
    <div class="wrap">
      <div class="hero-text">
        <h1>{{ __('Your Success in Law Begins with the Right Foundation.') }}</h1>
        <p>{{ __('Specialized legal education for Cairo University English Section Law Students.') }}</p>
        <div class="buttons">
          <a class="button gold" href="{{ route('courses') }}">{{ __('Explore Our Courses') }}</a>
          <a class="button outline" href="{{ route('register') }}">{{ __('Register Now') }}</a>
        </div>
      </div>
    </div>
  </section>

  <section class="band">
    <div class="wrap why">
      <div>
        <h2>{{ __('Why CENTER JUST?') }}</h2>
        <p class="lead">{{ __('Studying law in English means learning a new subject and its language at the same time. We help you with both.') }}</p>
        <a class="text-link" href="{{ route('about') }}">{{ __('More about us') }}</a>
      </div>
      <x-why-list/>
    </div>
  </section>

  <section class="band white">
    <div class="wrap">
      <div class="heading"><h2>{{ __('Academic Programs') }}</h2><p>{{ __('Start with your academic year.') }}</p></div>
      <x-year-cards :years="$years"/>
    </div>
  </section>

  @if ($featured->isNotEmpty())
    <section class="band">
      <div class="wrap">
        <div class="heading row"><h2>{{ __('Featured Courses') }}</h2><a class="text-link" href="{{ route('courses') }}">{{ __('See all courses') }}</a></div>
        <div class="courses">
          @foreach ($featured as $course)
            <x-course-card :course="$course"/>
          @endforeach
        </div>
      </div>
    </section>
  @endif

  <section class="photo-band">
    <div class="wrap">
      <div>
        <h2>{{ __('Prepare for exams with a clear method') }}</h2>
        <p>{{ __('See how we support students through lectures, materials and exam practice, and learn a simple way to structure a legal answer.') }}</p>
        <a class="button gold" href="{{ route('student-success') }}">{{ __('Student Success') }}</a>
      </div>
    </div>
  </section>

  <section class="band white">
    <div class="wrap">
      <div class="heading"><h2>{{ __('How to register') }}</h2></div>
      <x-how-to-register/>
    </div>
  </section>

  <x-closing :title="__('Ready to start?')" :text="__('Create your account, or ask us a question first.')" :button="__('Register Now')" :href="route('register')"/>
</x-layout>
