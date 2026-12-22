@props(['years', 'level' => 'h3'])
<div class="years">
  @foreach ($years as $year)
    <article>
      <header><{{ $level }}>{{ $year->text('name') }}</{{ $level }}><p>{{ $year->text('summary') }}</p></header>
      <ul>
        @forelse ($year->courses as $course)
          <li><a href="{{ route('course', $course) }}">{{ $course->text('title') }}</a></li>
        @empty
          <li><a href="{{ route('contact', ['year' => $year->slug]) }}">{{ __('Ask for the current subjects') }}</a></li>
        @endforelse
      </ul>
      <a class="text-link" href="{{ route('courses', ['year' => $year->slug]) }}">{{ __('See courses') }}</a>
    </article>
  @endforeach
</div>
