@props(['announcement'])
{{-- One announcement in a list. Needs the student's own notices loaded. --}}
@php($new = $announcement->notices->contains(fn ($notice) => $notice->read_at === null))
<li @class(['new' => $new])>
  <x-icon name="megaphone"/>
  <div>
    <h3><a href="{{ route('learn.announcement', $announcement) }}"><bdi>{{ $announcement->text('title') }}</bdi></a></h3>
    <p>{{ $announcement->sent_at->timezone(config('app.display_timezone'))->translatedFormat('j F Y') }} · {{ $announcement->kind->getLabel() }}</p>
  </div>
  @if ($new)<span class="new-mark">{{ __('New') }}</span>@endif
</li>
