@php
    $exam = $attempt->exam;
    $day = fn ($date) => $date->timezone(config('app.display_timezone'))->translatedFormat('j F Y, g:i a');
    $review = $attempt->showsAnswers();
    $comments = $attempt->answers->filter(fn ($answer) => filled($answer->feedback));
@endphp
<x-portal :title="$exam->text('title')" :intro="$exam->course->text('title')">
  @if (! $attempt->isReleased())
    <section class="panel empty-state">
      <x-icon name="done"/>
      <h2>{{ __('Your paper is handed in') }}</h2>
      <p>{{ $attempt->ended_by_time ? __('The time was over, so your saved answers were handed in by themselves.') : __('We have received your answers.') }}
        {{ $attempt->graded_at === null ? __('Your instructor still has to mark some of them. Your result then appears under "My Results".') : __('Your result appears under "My Results" when the center publishes it.') }}</p>
      <div class="buttons"><a class="button dark" href="{{ route('learn.exams') }}">{{ __('Back to my exams') }}</a></div>
    </section>
  @else
    <section class="panel score">
      <p class="score-number">{{ round($attempt->percent, 1) }}%</p>
      <div>
        <h2>{{ $attempt->passed ? __('Passed') : __('Not passed') }}</h2>
        <p>{{ __(':score of :total marks. You need :percent% to pass.', ['score' => $attempt->score, 'total' => $attempt->total_marks, 'percent' => $exam->pass_percent]) }}</p>
        <p>{{ __('Attempt :number', ['number' => $attempt->number]) }} · {{ __('Handed in on :date', ['date' => $day($attempt->submitted_at)]) }}</p>
      </div>
    </section>
    @if ($attempt->feedback)
      <section class="panel"><h2>{{ __('From your instructor') }}</h2><p class="lines" dir="auto">{{ $attempt->feedback }}</p></section>
    @endif
    @if ($review)
      @foreach ($attempt->answers as $answer)
        <section class="panel reviewed">
          <div class="section-head"><h2>{{ __('Question :number', ['number' => $answer->position]) }}</h2><strong>{{ __(':marks of :max marks', ['marks' => $answer->marks_awarded, 'max' => $answer->examQuestion->marks]) }}</strong></div>
          <p class="lines question-text" dir="auto">{{ $answer->examQuestion->wording() }}</p>
          <x-answer :answer="$answer"/>
          @if ($answer->examQuestion->type === \App\Enums\QuestionType::ShortAnswer && $answer->examQuestion->content['accepted'] && ! $answer->isFullyCorrect())
            <p><strong>{{ __('Correct answer') }}:</strong> <bdi>{{ implode(' | ', $answer->examQuestion->content['accepted']) }}</bdi></p>
          @endif
          @if ($answer->examQuestion->wording('explanation'))
            <h3>{{ $answer->examQuestion->type === \App\Enums\QuestionType::Essay ? __('Model answer') : __('Explanation') }}</h3>
            <p class="lines" dir="auto">{{ $answer->examQuestion->wording('explanation') }}</p>
          @endif
          @if ($answer->feedback)<h3>{{ __('From your instructor') }}</h3><p class="lines" dir="auto">{{ $answer->feedback }}</p>@endif
        </section>
      @endforeach
    @else
      @if ($comments->isNotEmpty())
        <section class="panel">
          <h2>{{ __('Comments on your answers') }}</h2>
          @foreach ($comments as $answer)<h3 class="group">{{ __('Question :number', ['number' => $answer->position]) }}</h3><p class="lines" dir="auto">{{ $answer->feedback }}</p>@endforeach
        </section>
      @endif
      @if ($exam->review === \App\Enums\AnswerReview::AfterClose && $exam->closes_at)
        <p class="notice">{{ __('You can see the correct answers here after :date.', ['date' => $day($exam->closes_at)]) }}</p>
      @endif
    @endif
  @endif
</x-portal>
