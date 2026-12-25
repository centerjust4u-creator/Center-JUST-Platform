<x-portal :title="__('My Progress')">
  @if ($enrollments->isEmpty())
    <x-no-courses/>
  @else
    <section class="panel">
      <h2>{{ __('Lectures completed in each course') }}</h2>
      <ul class="items">
        @foreach ($enrollments as $enrollment)
          <li class="with-meter">
            <h3><x-course-title :course="$enrollment->course"/></h3>
            <x-progress-bar :enrollment="$enrollment"/>
            <strong>{{ $enrollment->percent() }}%</strong>
          </li>
        @endforeach
      </ul>
    </section>
    @if ($results->isNotEmpty())
      <section class="panel">
        <h2>{{ __('Your exam results over time') }}</h2>
        @foreach ($results as $attempts)
          <h3 class="group"><x-course-title :course="$attempts->first()->exam->course"/></h3>
          <ul class="items">
            @foreach ($attempts as $attempt)
              <li class="with-meter">
                <h3><a href="{{ route('learn.attempt', $attempt) }}">{{ $attempt->exam->text('title') }}</a></h3>
                <div class="meter">
                  <progress max="100" value="{{ $attempt->percent }}" aria-label="{{ __('Score') }}"></progress>
                  <span>{{ $attempt->submitted_at->timezone(config('app.display_timezone'))->translatedFormat('j F Y') }}</span>
                </div>
                <strong>{{ round($attempt->percent) }}%</strong>
              </li>
            @endforeach
          </ul>
        @endforeach
      </section>
    @endif
    <section class="panel">
      <h2>{{ __('Lectures you completed') }}</h2>
      <ul class="items">
        @forelse ($done as $progress)
          <li>
            <x-icon name="done"/>
            <div><h3>{{ $progress->lecture->text('title') }}</h3><p><x-course-title :course="$progress->lecture->course"/></p></div>
            <span class="state">{{ $progress->completed_at->timezone(config('app.display_timezone'))->translatedFormat('j F Y') }}</span>
          </li>
        @empty
          <li class="none">{{ __('A lecture is completed when you have watched it, or when you mark it yourself.') }}</li>
        @endforelse
      </ul>
    </section>
  @endif
</x-portal>
