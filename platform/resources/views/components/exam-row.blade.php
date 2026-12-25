@props(['exam'])
{{-- One exam in a list. Needs its course and the student's own attempts loaded. --}}
@php($day = fn ($date) => $date->timezone(config('app.display_timezone'))->translatedFormat('j F Y, g:i a'))
<li>
  <x-icon name="check"/>
  <div>
    <h3><a href="{{ route('learn.exam', $exam) }}">{{ $exam->text('title') }}</a></h3>
    <p><x-course-title :course="$exam->course"/> · {{ __(':count minutes', ['count' => $exam->duration_minutes]) }}</p>
  </div>
  <span class="state">
    @if ($exam->attempts->contains->isRunning()){{ __('You have started it') }}
    @elseif ($exam->opens_at?->isFuture()){{ __('Opens on :date', ['date' => $day($exam->opens_at)]) }}
    @elseif ($exam->isOpen() && $exam->closes_at){{ __('Closes on :date', ['date' => $day($exam->closes_at)]) }}
    @elseif ($exam->hasClosed() && $exam->attempts->isEmpty()){{ __('You did not take it') }}
    @endif
  </span>
</li>
