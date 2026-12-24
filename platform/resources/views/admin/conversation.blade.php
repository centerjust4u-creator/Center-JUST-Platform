@php($inquiry = $getRecord()->load('messages.author'))
<div class="cj-talk">
  @if ($inquiry->message)
    <article>
      <h3><bdi>{{ $inquiry->name }}</bdi> <span>{{ $inquiry->created_at->timezone(config('app.display_timezone'))->translatedFormat('j F Y, g:i a') }}</span></h3>
      <p dir="auto">{{ new \Illuminate\Support\HtmlString(\App\Support\PlainText::encode($inquiry->message)) }}</p>
    </article>
  @endif
  @foreach ($inquiry->messages as $message)
    <article @class(['ours' => $message->from_staff])>
      <h3><bdi>{{ $message->author->name }}</bdi> <span>{{ $message->created_at->timezone(config('app.display_timezone'))->translatedFormat('j F Y, g:i a') }}</span></h3>
      <p dir="auto">{{ new \Illuminate\Support\HtmlString(\App\Support\PlainText::encode($message->body)) }}</p>
    </article>
  @endforeach
</div>
