@php($day = fn ($date) => $date->timezone(config('app.display_timezone'))->translatedFormat('j F Y, g:i a'))
<x-portal :title="$exam->text('title')" :intro="$exam->course->text('title')">
  @if (session('problem'))<p class="notice bad" role="alert">{{ session('problem') }}</p>@endif
  <section class="panel">
    <dl class="facts exam-facts">
      <dt>{{ __('Questions') }}</dt><dd>{{ $exam->questionCount() }}</dd>
      <dt>{{ __('Total marks') }}</dt><dd>{{ $exam->totalMarks() }}</dd>
      <dt>{{ __('To pass') }}</dt><dd>{{ $exam->pass_percent }}%</dd>
      <dt>{{ __('Duration') }}</dt><dd>{{ __(':count minutes', ['count' => $exam->duration_minutes]) }}</dd>
      @if ($exam->opens_at)<dt>{{ __('Opens on') }}</dt><dd>{{ $day($exam->opens_at) }}</dd>@endif
      @if ($exam->closes_at)<dt>{{ __('Closes on') }}</dt><dd>{{ $day($exam->closes_at) }}</dd>@endif
      <dt>{{ __('Attempts left') }}</dt><dd>{{ __(':left of :total', ['left' => $left, 'total' => $exam->attempts_allowed]) }}</dd>
    </dl>
    @if ($exam->text('instructions'))<h2>{{ __('Instructions') }}</h2><p class="lines" dir="auto">{{ $exam->text('instructions') }}</p>@endif
    @if ($running)
      <div class="buttons start"><a class="button gold" href="{{ route('learn.attempt', $running) }}">{{ $exam->is_quiz ? __('Go on with the quiz') : __('Go on with the exam') }}</a></div>
    @elseif ($exam->isOpen() && $canStudy && $left > 0)
      <h2>{{ __('Before you start') }}</h2>
      <ul class="rules">
        <li>{{ __('The clock starts when you press the button. It does not stop if you close the page.') }}</li>
        @if ($exam->closes_at)<li>{{ $exam->is_quiz ? __('Every paper is handed in when the quiz closes, even if you started late.') : __('Every paper is handed in when the exam closes, even if you started late.') }}</li>@endif
        <li>{{ __('Your answers are saved while you work. If the internet connection stops, keep the page open: they are sent when it comes back.') }}</li>
        <li>{{ __('When the time is over, your paper is handed in by itself.') }}</li>
      </ul>
      <form class="bare start" method="post" action="{{ route('learn.exam.start', $exam) }}">@csrf<button class="button gold" type="submit">{{ $exam->is_quiz ? __('Start the quiz now') : __('Start the exam now') }}</button></form>
    @elseif ($exam->opens_at?->isFuture())
      <p class="empty">{{ $exam->is_quiz ? __('The quiz is not open yet.') : __('The exam is not open yet.') }}</p>
    @elseif ($exam->hasClosed())
      <p class="empty">{{ $exam->is_quiz ? __('This quiz has closed.') : __('This exam has closed.') }}</p>
    @elseif ($left === 0)
      <p class="empty">{{ __('You have used all your attempts.') }}</p>
    @else
      <p class="empty">{{ $exam->is_quiz ? __('This quiz is not open for you now.') : __('This exam is not open for you now.') }}</p>
    @endif
  </section>
  @if ($attempts->isNotEmpty())
    <section class="panel">
      <h2>{{ __('Your attempts') }}</h2>
      <ul class="items">@foreach ($attempts as $attempt)<x-attempt-row :attempt="$attempt" :named="false"/>@endforeach</ul>
    </section>
  @endif
</x-portal>
