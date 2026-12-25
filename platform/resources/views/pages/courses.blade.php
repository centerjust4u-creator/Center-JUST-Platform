<x-layout :title="__('Courses')" :description="__('Law courses for each academic year of the English Section.')">
  <x-banner photo="library" :title="__('Courses')" :text="__('Choose your year to see its subjects.')"/>
  <section class="band">
    <div class="wrap">
      <nav class="filters" aria-label="{{ __('Academic year') }}">
        <a href="{{ route('courses', array_filter(['term' => $term?->value])) }}" @if (! $chosen) aria-current="true" @endif>{{ __('All years') }}</a>
        @foreach ($years as $year)
          <a href="{{ route('courses', array_filter(['year' => $year->slug, 'term' => $term?->value])) }}" @if ($chosen?->is($year)) aria-current="true" @endif>{{ $year->text('name') }}</a>
        @endforeach
      </nav>
      @if ($hasTerms)
        <nav class="filters" aria-label="{{ __('Term') }}">
          <a href="{{ route('courses', array_filter(['year' => $chosen?->slug])) }}" @if (! $term) aria-current="true" @endif>{{ __('Both terms') }}</a>
          @foreach (\App\Enums\Term::cases() as $choice)
            <a href="{{ route('courses', array_filter(['year' => $chosen?->slug, 'term' => $choice->value])) }}" @if ($term === $choice) aria-current="true" @endif>{{ $choice->getLabel() }}</a>
          @endforeach
        </nav>
      @endif
      @foreach ($shown as $year)
        <section class="year-courses">
          <h2>{{ $year->text('name') }}</h2>
          @foreach (\App\Enums\Term::divide($courses->get($year->id, collect()), $term) as $group)
            @if ($group['heading'])<h3 class="term">{{ $group['heading'] }}</h3>@endif
            @if ($group['courses']->isEmpty())
              <p>{{ __('The courses of this term will be listed here.') }} <a class="text-link" href="{{ route('contact', ['year' => $year->slug]) }}">{{ __('Ask about this year') }}</a></p>
            @endif
            <div class="courses">
              @foreach ($group['courses'] as $course)
                <x-course-card :course="$course" :level="$group['heading'] ? 'h4' : 'h3'"/>
              @endforeach
            </div>
          @endforeach
        </section>
      @endforeach
    </div>
  </section>
  <x-closing :title="__('Looking for another subject?')" :text="__('Tell us which one and we will let you know.')" :button="__('Contact Us')" :href="route('contact')"/>
</x-layout>
