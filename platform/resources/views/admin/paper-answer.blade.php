{{-- One question of a paper: the question, the student's answer, and the correct one. --}}
@php($question = $answer->examQuestion)
<div class="cj-answer">
  <p class="cj-question" dir="auto">{{ $question->wording() }}</p>
  <x-answer :answer="$answer" staff/>
  @if ($question->type === \App\Enums\QuestionType::ShortAnswer && $question->content['accepted'])
    <p><strong>{{ __('Accepted answers') }}:</strong> <bdi>{{ implode(' | ', $question->content['accepted']) }}</bdi></p>
  @endif
  @if ($question->wording('explanation'))
    <div><strong>{{ $question->type === \App\Enums\QuestionType::Essay ? __('Model answer') : __('Explanation') }}</strong><p class="cj-lines" dir="auto">{{ $question->wording('explanation') }}</p></div>
  @endif
  @foreach ($answer->gradings as $grading)
    <p class="cj-small">{{ __(':marks marks by :name on :date', ['marks' => $grading->marks, 'name' => $grading->grader->name, 'date' => $grading->created_at->timezone(config('app.display_timezone'))->translatedFormat('j F Y, g:i a')]) }}</p>
  @endforeach
</div>
