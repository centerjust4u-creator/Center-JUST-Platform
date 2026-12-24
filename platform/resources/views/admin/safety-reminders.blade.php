<x-filament-widgets::widget class="cj-reminders">
  @foreach ($reminders as $reminder)
    <div>
      <p><strong>{{ $reminder['title'] }}</strong> {{ $reminder['text'] }}</p>
      <a href="{{ $reminder['url'] }}">{{ $reminder['link'] }}</a>
    </div>
  @endforeach
</x-filament-widgets::widget>
