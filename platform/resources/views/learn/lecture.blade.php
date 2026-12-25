<x-portal :title="$lecture->text('title')">
  <p class="crumbs"><a class="text-link" href="{{ route('learn.course', $lecture->course) }}"><x-course-title :course="$lecture->course"/></a> <span>{{ $lecture->section->text('title') }}</span></p>
  @if ($lecture->video?->isReady())
    <video class="player" controls playsinline preload="metadata" controlslist="nodownload" src="{{ route('learn.video', $lecture) }}"
      @if ($tracked)
        data-save="{{ route('learn.progress.save', $lecture) }}" data-token="{{ csrf_token() }}" data-start="{{ $tracked->completed_at ? 0 : $tracked->position_seconds }}"
      @endif
    ></video>
    <p class="notice bad" id="video-problem" hidden>{{ __('The video cannot be played. Check your internet connection, then reload the page. If it goes on, please contact us.') }}</p>
  @else
    <section class="panel"><p class="empty">{{ __('This lecture has no video yet.') }}</p></section>
  @endif
  <div class="lecture-bar">
    @if ($tracked)
      <form method="post" action="{{ route('learn.complete', $lecture) }}">
        @csrf
        <p class="completed" id="completed" role="status" @if (! $tracked->completed_at) hidden @endif><x-icon name="done"/>{{ __('Completed') }}</p>
        @if ($tracked->completed_at)
          <button class="button plain" type="submit" name="completed" value="0">{{ __('Mark as not completed') }}</button>
        @else
          <button class="button dark" id="complete" type="submit" name="completed" value="1">{{ __('Mark as completed') }}</button>
        @endif
      </form>
    @endif
    <nav aria-label="{{ __('Lectures') }}">
      @if ($previous)<a class="button plain" rel="prev" href="{{ route('learn.lecture', $previous) }}">{{ __('Previous lecture') }}</a>@endif
      @if ($next)<a class="button gold" rel="next" href="{{ route('learn.lecture', $next) }}">{{ __('Next lecture') }}</a>@endif
    </nav>
  </div>
  @if ($lecture->text('description'))
    <section class="panel"><h2>{{ __('About this lecture') }}</h2><p class="lines">{{ $lecture->text('description') }}</p></section>
  @endif
  @if ($lecture->materials->isNotEmpty())
    <section class="panel">
      <h2>{{ __('Study materials') }}</h2>
      <ul class="items">@foreach ($lecture->materials as $material)<x-material-row :material="$material"/>@endforeach</ul>
    </section>
  @endif
</x-portal>
