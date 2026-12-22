<x-layout :title="__('Courses')" :description="__('Law courses for each academic year of the English Section.')">
  <x-banner photo="library" :title="__('Courses')" :text="__('Choose your year to see its subjects.')"/>
  <section class="band">
    <div class="wrap">
      <nav class="filters" aria-label="{{ __('Academic year') }}">
        <a href="{{ route('courses') }}" @if (! $chosen) aria-current="true" @endif>{{ __('All years') }}</a>
        @foreach ($years as $year)
          <a href="{{ route('courses', ['year' => $year->slug]) }}" @if ($chosen?->is($year)) aria-current="true" @endif>{{ $year->text('name') }}</a>
        @endforeach
      </nav>
      <div class="courses">
        @foreach ($shown as $year)
          @forelse ($courses->get($year->id, []) as $course)
            <x-course-card :course="$course" level="h2"/>
          @empty
            <article>
              <p class="tag">{{ $year->text('name') }}</p>
              <h2>{{ __(':year subjects', ['year' => $year->text('name')]) }}</h2>
              <p>{{ __('Contact us for the current list of courses for this year.') }}</p>
              <div class="card-links">
                <a class="button dark" href="{{ route('contact', ['year' => $year->slug]) }}">{{ __('Ask about this year') }}</a>
              </div>
            </article>
          @endforelse
        @endforeach
      </div>
    </div>
  </section>
  <x-closing :title="__('Looking for another subject?')" :text="__('Tell us which one and we will let you know.')" :button="__('Contact Us')" :href="route('contact')"/>
</x-layout>
