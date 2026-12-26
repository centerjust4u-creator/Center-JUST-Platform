@php($url = fn (array $change) => route('courses', array_filter(array_merge(['language' => $language === \App\Enums\CourseLanguage::English ? null : $language->value, 'year' => $chosen?->slug, 'term' => $term?->value], $change))))
<x-layout :title="__('Courses')" :description="__('Law courses for each academic year of the English Section.')">
  <x-banner photo="library" :title="__('Courses')" :text="$own ? __('The courses of your academic year.') : __('Choose your year to see its subjects.')">
    <p class="total">{{ __('Total courses') }}: <strong>{{ $total }}</strong></p>
  </x-banner>
  <section class="band">
    <div class="wrap">
      @if (session('status') === 'other-year')
        <p class="notice" role="status">{{ __('That course is for another academic year. These are the courses of your year.') }} <a class="text-link" href="{{ route('learn.help') }}">{{ __('Is your year wrong? Write to us') }}</a></p>
      @endif
      @unless ($own)
      <nav class="filters" aria-label="{{ __('Academic year') }}">
        <a href="{{ $url(['year' => null]) }}" @if (! $chosen) aria-current="true" @endif>{{ __('All years') }}</a>
        @foreach ($years as $year)
          <a href="{{ $url(['year' => $year->slug]) }}" @if ($chosen?->is($year)) aria-current="true" @endif>{{ $year->text('name') }}</a>
        @endforeach
      </nav>
      @endunless
      @if ($hasTerms)
        <nav class="filters" aria-label="{{ __('Term') }}">
          <a href="{{ $url(['term' => null]) }}" @if (! $term) aria-current="true" @endif>{{ __('Both terms') }}</a>
          @foreach (\App\Enums\Term::cases() as $choice)
            <a href="{{ $url(['term' => $choice->value]) }}" @if ($term === $choice) aria-current="true" @endif>{{ $choice->getLabel() }}</a>
          @endforeach
        </nav>
      @endif
      @if ($shown->isEmpty())
        <p class="none-yet">{{ __('New courses will be listed here. Tell us which subject you need.') }} <a class="text-link" href="{{ route('contact') }}">{{ __('Contact Us') }}</a></p>
      @endif
      @foreach ($shown as $year)
        <section class="year-courses by-language">
          <h2>{{ $year->text('name') }}</h2>
          <x-language-tabs :year="$year" :courses="$courses->get($year->id, collect())->when($term, fn ($all) => $all->where('term', $term))" :chosen="$language"/>
          @foreach (\App\Enums\CourseLanguage::cases() as $choice)
            @php($taught = $courses->get($year->id, collect())->where('language', $choice))
            <div class="taught-in-{{ $choice->value }}">
              @if ($taught->isEmpty())
                <p class="none-yet">{{ __('New courses will be listed here. Tell us which subject you need.') }} <a class="text-link" href="{{ route('contact', ['year' => $year->slug]) }}">{{ __('Ask about this year') }}</a></p>
              @else
                @foreach (\App\Enums\Term::divide($taught, $term) as $group)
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
              @endif
            </div>
          @endforeach
        </section>
      @endforeach
    </div>
  </section>
  <x-closing :title="__('Looking for another subject?')" :text="__('Tell us which one and we will let you know.')" :button="__('Contact Us')" :href="route('contact')"/>
</x-layout>
