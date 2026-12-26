{{-- The exam while a student takes it. Without JavaScript it is one long form that still works. --}}
@php
    use App\Enums\QuestionType;
    $exam = $attempt->exam;
    $other = app()->getLocale() === 'ar' ? 'en' : 'ar';
    $file = fn (string $path) => asset($path).'?v='.filemtime(public_path($path));
    $words = [
        'saved' => __('All answers are saved'), 'saving' => __('Saving...'),
        'offline' => __('No connection. Keep this page open: your answers are sent when it comes back.'),
        'signedOut' => __('You are no longer signed in. Your last answers are kept on this device. Sign in again in this browser, then load this page again.'),
        'over' => __('The time is over. Your paper is being handed in.'),
        'overOffline' => __('The time is over. The answers that were saved are handed in by themselves. Load this page again when you have a connection.'),
        'failed' => __('Your paper could not be handed in yet. We try again in a moment. Keep this page open.'),
        'unanswered' => __('Questions without an answer: :numbers'), 'flagged' => __('Marked to look at again: :numbers'), 'complete' => __('You have answered every question.'),
        'fiveMinutes' => __('Five minutes left'), 'oneMinute' => __('One minute left'), 'comma' => __(', '),
    ];
@endphp
<x-page :title="$exam->text('title')" private>
  <x-slot:head>
    <link rel="stylesheet" href="{{ $file('css/learn.css') }}">
    <script src="{{ $file('js/exam.js') }}" defer></script>
  </x-slot:head>
  <form id="paper" class="paper" method="post" action="{{ $preview ? '#' : route('learn.attempt.submit', $attempt) }}" autocomplete="off"
    data-left="{{ $attempt->secondsLeft() }}" data-token="{{ csrf_token() }}" data-words="{{ json_encode($words) }}"
    @unless ($preview) data-attempt="{{ $attempt->id }}" data-save="{{ route('learn.attempt.save', $attempt) }}" @endunless>
    @csrf
    <header class="paper-bar">
      <div class="wrap">
        <img src="{{ asset('assets/logo-emblem.webp') }}" width="300" height="189" alt="CENTER JUST">
        <h1>{{ $exam->text('title') }}</h1>
        <x-theme/>
        <a class="lang" href="?lang={{ $other }}" lang="{{ $other }}">{{ $other === 'ar' ? 'العربية' : 'English' }}</a>
        <p class="clock"><span class="sr">{{ __('Time left') }}</span> <b id="clock" dir="ltr">{{ gmdate('G:i:s', $attempt->secondsLeft()) }}</b></p>
      </div>
    </header>
    <main class="wrap paper-body">
      <div class="paper-messages">
        <p class="paper-name"><x-icon name="user"/><bdi>{{ auth()->user()->name }}</bdi></p>
        @if ($preview)<p class="notice">{{ $exam->is_quiz ? __('This is how a student sees the quiz. Nothing you do here is saved.') : __('This is how a student sees the exam. Nothing you do here is saved.') }} <a class="text-link" href="{{ url()->previous() }}">{{ __('Back to my pages') }}</a></p>@endif
        <p class="notice bad" id="problem" role="alert" hidden></p>
        <p class="sr" id="announce" role="status"></p>
      </div>
      <div class="paper-questions">
        @foreach ($attempt->answers as $answer)
          @php
              $question = $answer->examQuestion;
              $name = "answers[$answer->id][response]";
              $id = "q$answer->position";
          @endphp
          <fieldset class="panel paper-question" id="{{ $id }}" data-answer="{{ $answer->id }}" data-number="{{ $answer->position }}" tabindex="-1">
            <legend class="paper-number">{{ __('Question :number of :total', ['number' => $answer->position, 'total' => $attempt->answers->count()]) }} <span>{{ __(':marks marks', ['marks' => $question->marks]) }}</span></legend>
            <p class="lines question-text" dir="auto" id="{{ $id }}-text">{{ $question->wording() }}</p>
            @if ($question->type === QuestionType::MultipleSelect)<p class="hint">{{ __('Choose every correct answer. The marks are given only when all of them are chosen and no wrong one.') }}</p>@endif
            @if ($question->type->hasChoices())
              @php($many = $question->type === QuestionType::MultipleSelect)
              <div class="choices">
                @foreach ($answer->choices() as $choice)
                  <label><input type="{{ $many ? 'checkbox' : 'radio' }}" name="{{ $name }}{{ $many ? '[]' : '' }}" value="{{ $choice['id'] }}" @checked(in_array($choice['id'], (array) $answer->response, true))><span dir="auto">{{ $choice['text'] }}</span></label>
                @endforeach
              </div>
            @elseif ($question->type === QuestionType::Matching)
              <div class="pairs">
                @foreach ($answer->items() as $item)
                  <label for="{{ $id }}-{{ $item['id'] }}" dir="auto">{{ $item['text'] }}</label>
                  <select id="{{ $id }}-{{ $item['id'] }}" name="{{ $name }}[{{ $item['id'] }}]" data-item="{{ $item['id'] }}">
                    <option value="">{{ __('Choose its match') }}</option>
                    @foreach ($answer->choices() as $choice)<option value="{{ $choice['id'] }}" @selected(($answer->response[$item['id']] ?? null) === $choice['id'])>{{ $choice['text'] }}</option>@endforeach
                  </select>
                @endforeach
              </div>
            @elseif ($question->type === QuestionType::ShortAnswer)
              <input type="text" name="{{ $name }}" value="{{ $answer->response }}" maxlength="{{ $question::SHORT_ANSWER_LENGTH }}" dir="auto" aria-labelledby="{{ $id }}-text">
            @else
              <textarea name="{{ $name }}" rows="14" maxlength="{{ $question::ESSAY_LENGTH }}" dir="auto" aria-labelledby="{{ $id }}-text">{{ $answer->response }}</textarea>
            @endif
            <div class="paper-extra">
              <label class="check"><input type="checkbox" name="answers[{{ $answer->id }}][marked]" value="1" data-mark @checked($answer->marked_for_review)>{{ __('Look at this again later') }}</label>
              <button class="text-link" type="button" data-clear hidden>{{ __('Clear my answer') }}</button>
            </div>
          </fieldset>
        @endforeach
        <div class="paper-steps">
          <button class="button plain" type="button" id="previous" hidden>{{ __('Previous') }}</button>
          <button class="button dark" type="button" id="next" hidden>{{ __('Next') }}</button>
          <button class="button gold" type="submit" id="finish" @disabled($preview)>{{ $exam->is_quiz ? __('Hand in the quiz') : __('Hand in the exam') }}</button>
        </div>
      </div>
      <aside class="panel paper-map">
        <h2>{{ __('Questions') }}</h2>
        <ol>
          @foreach ($attempt->answers as $answer)<li><a href="#q{{ $answer->position }}" data-go="{{ $answer->position }}">{{ $answer->position }}</a></li>@endforeach
        </ol>
        <p class="hint map-key"><span class="done"></span>{{ __('Answered') }} <span class="flagged"></span>{{ __('Look again') }}</p>
        <p class="saved" id="saved" role="status"></p>
      </aside>
    </main>
    <dialog id="confirm" aria-labelledby="confirm-title">
      <h2 id="confirm-title">{{ $exam->is_quiz ? __('Hand in the quiz?') : __('Hand in the exam?') }}</h2>
      <p id="confirm-text"></p>
      <p id="confirm-flagged"></p>
      <p>{{ __('After this you cannot change your answers.') }}</p>
      <div class="buttons">
        <button class="button plain" type="button" id="back">{{ __('Go back to the questions') }}</button>
        <button class="button gold" type="button" id="submit">{{ __('Yes, hand it in') }}</button>
      </div>
    </dialog>
  </form>
</x-page>
