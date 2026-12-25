<x-portal :title="$course->text('title')" :intro="$course->academicYear->text('name')">
  <section class="panel course-top">
    @if ($course->instructors->isNotEmpty())<p><strong>{{ __('Instructor') }}:</strong> {{ $course->instructors->map->text('name')->join(__(', ')) }}</p>@endif
    @if ($course->text('description'))<p>{{ $course->text('description') }}</p>@endif
    @if ($enrollment)<x-progress-bar :enrollment="$enrollment"/>@endif
  </section>
  <section class="panel">
    <h2>{{ __('Lectures') }}</h2>
    <ul class="items">
      @forelse ($course->lectures as $lecture)<x-lecture-row :lecture="$lecture"/>@empty<li class="none">{{ __('No lectures have been published yet.') }}</li>@endforelse
    </ul>
  </section>
  @if ($course->materials->isNotEmpty())
    <section class="panel">
      <h2>{{ __('Study materials for the whole course') }}</h2>
      <ul class="items">
        @foreach ($course->materials as $material)<x-material-row :material="$material"/>@endforeach
      </ul>
    </section>
  @endif
  @if ($course->quizzes->isNotEmpty())
    <section class="panel">
      <h2>{{ __('Quizzes') }}</h2>
      <ul class="items">
        @foreach ($course->quizzes as $quiz)<x-exam-row :exam="$quiz" :named="false"/>@endforeach
      </ul>
    </section>
  @endif
  @if ($course->games->isNotEmpty())
    <section class="panel">
      <h2>{{ __('Games and activities') }}</h2>
      <ul class="items">
        @foreach ($course->games as $game)
          <li>
            <x-icon name="game"/>
            <div><h3><a href="{{ route('learn.game', $game) }}">{{ $game->text('title') }}</a></h3></div>
            <span class="row-links"><a class="text-link" href="{{ route('learn.game', $game) }}">{{ __('Play') }}<span class="sr">: {{ $game->text('title') }}</span></a></span>
          </li>
        @endforeach
      </ul>
    </section>
  @endif
</x-portal>
