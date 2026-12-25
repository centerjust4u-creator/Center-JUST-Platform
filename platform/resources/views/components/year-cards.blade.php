@props(['years', 'level' => 'h3'])
<div class="years">
  @foreach ($years as $year)
    <article>
      <header><{{ $level }}>{{ $year->text('name') }}</{{ $level }}><p>{{ $year->text('summary') }}</p></header>
      @foreach (\App\Enums\Term::divide($year->courses) as $group)
        @if ($group['heading'])<p class="term">{{ $group['heading'] }}</p>@endif
        <ul>
          @forelse ($group['courses'] as $course)
            <li><a href="{{ route('course', $course) }}"><x-course-title :course="$course"/></a>@if ($course->language === \App\Enums\CourseLanguage::Arabic) <small>({{ __('Taught in Arabic') }})</small>@endif</li>
          @empty
            <li><a href="{{ route('contact', ['year' => $year->slug]) }}">{{ __('Ask for the current subjects') }}</a></li>
          @endforelse
        </ul>
      @endforeach
      <a class="text-link" href="{{ route('courses', ['year' => $year->slug]) }}">{{ __('See courses') }}</a>
    </article>
  @endforeach
</div>
