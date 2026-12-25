@props(['lecture', 'course' => null])
{{-- One lecture in a list. Needs its video and the student's own progress loaded. --}}
@php
    $open = $lecture->isOpen() || auth()->user()->can('update', $lecture);
    $done = $lecture->progress->first()?->completed_at !== null;
    $length = $lecture->video?->length();
@endphp
<li @class(['locked' => ! $open])>
  <x-icon :name="! $open ? 'lock' : ($done ? 'done' : 'play')"/>
  <div>
    <h3>@if ($open)<a href="{{ route('learn.lecture', $lecture) }}">{{ $lecture->text('title') }}</a>@else{{ $lecture->text('title') }}@endif</h3>
    @if ($course || $length)<p>@if ($course)<x-course-title :course="$course"/>@endif{{ $course && $length ? ' · ' : '' }}{{ $length }}</p>@endif
  </div>
  <span class="state">
    @if (! $lecture->isOpen() && $lecture->available_from)
      {{ __('Opens on :date', ['date' => $lecture->available_from->timezone(config('app.display_timezone'))->translatedFormat('j F Y, g:i a')]) }}
    @elseif ($done)
      {{ __('Completed') }}
    @elseif ($lecture->progress->isNotEmpty())
      {{ __('Started') }}
    @endif
  </span>
</li>
