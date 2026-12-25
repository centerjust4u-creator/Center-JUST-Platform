@props(['course', 'level' => 'h3'])
@php
    $terms = array_filter([
        $course->instructors->map->text('name')->join(__(', ')),
        $course->price(),
        $course->starts_on ? __('Starts :date', ['date' => $course->starts_on->translatedFormat('j F Y')]) : null,
    ]);
@endphp
<article>
  <p class="tag">{{ $course->yearAndTerm() }}</p>
  <{{ $level }}><a href="{{ route('course', $course) }}">{{ $course->text('title') }}</a></{{ $level }}>
  @unless (str_starts_with($course->text('title'), $course->subject->text('name')) || str_starts_with($course->subject->text('name'), $course->text('title')))
    <p>{{ __('Subject') }}: {{ $course->subject->text('name') }}</p>
  @endunless
  <p class="terms">{{ $terms ? implode(' · ', $terms) : __('Instructor, price and dates on request.') }}</p>
  <div class="card-links">
    @if ($course->is_enrollment_open)
      <x-register-link :course="$course" class="button dark">{{ __('Register') }}</x-register-link>
    @else
      <span>{{ __('Registration is closed') }}</span>
    @endif
    <a class="text-link" href="{{ route('course', $course) }}">{{ __('Course details') }}</a>
  </div>
</article>
