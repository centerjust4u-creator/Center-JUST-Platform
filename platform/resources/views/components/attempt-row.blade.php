@props(['attempt', 'named' => true])
{{-- One paper in a list, with its result if that is out. Needs its exam loaded. --}}
<li>
  <x-icon name="award"/>
  <div>
    <h3><a href="{{ route('learn.attempt', $attempt) }}">{{ $named ? $attempt->exam->text('title') : __('Attempt :number', ['number' => $attempt->number]) }}</a></h3>
    <p>@if ($named)<x-course-title :course="$attempt->exam->course"/>@if ($attempt->number > 1) · {{ __('Attempt :number', ['number' => $attempt->number]) }}@endif · @endif{{ ($attempt->submitted_at ?? $attempt->started_at)->timezone(config('app.display_timezone'))->translatedFormat('j F Y, g:i a') }}</p>
  </div>
  <span class="state">
    @if ($attempt->isRunning()){{ __('Not handed in yet') }}
    @elseif ($attempt->isReleased())<strong>{{ round($attempt->percent, 1) }}%</strong> {{ $attempt->passed ? __('Passed') : __('Not passed') }}
    @else{{ __('Result not out yet') }}
    @endif
  </span>
</li>
