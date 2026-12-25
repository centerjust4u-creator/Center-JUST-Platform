@props(['years', 'level' => 'h3'])
<div class="years">
  @foreach ($years as $year)
    <article class="by-language">
      <header><{{ $level }}>{{ $year->text('name') }}</{{ $level }}><p>{{ $year->text('summary') }}</p></header>
      <x-language-tabs :year="$year" :courses="$year->courses"/>
      @foreach (\App\Enums\CourseLanguage::cases() as $language)
        <div class="taught-in-{{ $language->value }}">
          @foreach (\App\Enums\Term::divide($year->courses->where('language', $language)) as $group)
            @if ($group['heading'])<p class="term">{{ $group['heading'] }}</p>@endif
            <ul>
              @forelse ($group['courses'] as $course)
                <li><a href="{{ route('course', $course) }}"><x-course-title :course="$course"/></a></li>
              @empty
                <li><a href="{{ route('contact', ['year' => $year->slug]) }}">{{ __('Ask for the current subjects') }}</a></li>
              @endforelse
            </ul>
          @endforeach
          <a class="text-link" href="{{ route('courses', array_filter(['language' => $language === \App\Enums\CourseLanguage::English ? null : $language->value, 'year' => $year->slug])) }}">{{ __('See courses') }}</a>
        </div>
      @endforeach
    </article>
  @endforeach
</div>
