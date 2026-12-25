@props(['courses', 'chosen', 'route'])
@if ($courses->count() > 1)
  <nav class="filters" aria-label="{{ __('Course') }}">
    <a href="{{ route($route) }}" @if (! $chosen) aria-current="true" @endif>{{ __('All courses') }}</a>
    @foreach ($courses as $course)
      <a href="{{ route($route, ['course' => $course->slug]) }}" @if ($chosen?->is($course)) aria-current="true" @endif><x-course-title :course="$course"/></a>
    @endforeach
  </nav>
@endif
