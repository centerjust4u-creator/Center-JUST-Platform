@props(['answer', 'staff' => false])
{{-- What a student answered beside the correct answer. Only for staff and for a released review. --}}
@php($type = $answer->examQuestion->type)
@if ($answer->response === null)
  <p class="answer-none">{{ __('No answer') }}</p>
@endif
@if ($type->hasChoices())
  <ul class="answer-choices">
    @foreach ($answer->comparison() as $choice)
      <li @class(['right' => $choice['correct'], 'wrong' => $choice['chosen'] && ! $choice['correct']])>
        <span dir="auto">{{ $choice['text'] }}</span>
        @if ($choice['chosen'] || $choice['correct'])
          <strong>{{ $choice['chosen'] ? ($choice['correct'] ? __('Chosen, correct') : __('Chosen, not correct')) : __('Correct answer') }}</strong>
        @endif
      </li>
    @endforeach
  </ul>
@elseif ($type === \App\Enums\QuestionType::Matching)
  <ul class="answer-choices">
    @foreach ($answer->comparison() as $pair)
      <li @class(['right' => $pair['correct'], 'wrong' => ! $pair['correct']])>
        <span><b dir="auto">{{ $pair['text'] }}</b>: <span dir="auto">{{ $pair['given'] ?? __('No answer') }}</span></span>
        <strong>{{ $pair['correct'] ? __('Correct') : __('Correct answer').': '.$pair['expected'] }}</strong>
      </li>
    @endforeach
  </ul>
@elseif ($answer->response !== null)
  <p class="answer-text" dir="auto">{{ $answer->response }}</p>
@endif
