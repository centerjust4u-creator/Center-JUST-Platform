@php($day = fn ($date) => $date->timezone(config('app.display_timezone'))->translatedFormat('j F Y, g:i a'))
<x-portal :title="$inquiry->topic->label()" :intro="$inquiry->course?->text('title')">
  <p class="crumbs"><a class="text-link" href="{{ route('learn.help') }}">{{ __('All my messages') }}</a><span>{{ $inquiry->handled_at ? __('Answered') : __('Waiting for our reply') }}</span></p>
  @if (session('status') === 'message-sent')<p class="notice" role="status">{{ __('Your message is sent. You get an email when we answer.') }}</p>@endif
  <section class="talk">
    @if ($inquiry->message || $inquiry->messages->isEmpty())
      <article class="mine"><h2>{{ __('You') }} <span>{{ $day($inquiry->created_at) }}</span></h2><p class="lines" dir="auto">{{ $inquiry->message ?? __('No message') }}</p></article>
    @endif
    @foreach ($inquiry->messages as $message)
      <article @class(['mine' => ! $message->from_staff])>
        <h2>@if ($message->from_staff)<bdi>{{ $message->author->name }}</bdi>@else{{ __('You') }}@endif <span>{{ $day($message->created_at) }}</span></h2>
        @if ($message->from_staff)
          <p class="written" dir="auto">{{ \App\Support\PlainText::withLinks($message->body) }}</p>
        @else
          <p class="lines" dir="auto">{{ $message->body }}</p>
        @endif
      </article>
    @endforeach
  </section>
  <section>
    <form method="post" action="{{ route('learn.help.reply', $inquiry) }}">
      @csrf
      <x-field name="message" type="textarea" :label="__('Write again')" rows="4" maxlength="5000" dir="auto" wide required/>
      <div class="wide"><button class="button dark" type="submit">{{ __('Send message') }}</button></div>
    </form>
  </section>
</x-portal>
