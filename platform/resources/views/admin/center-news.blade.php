<x-filament-widgets::widget class="cj-news">
  @foreach ($news as $announcement)
    <details @if ($loop->first) open @endif>
      <summary><bdi>{{ $announcement->text('title') }}</bdi> <span>{{ $announcement->sent_at->timezone(config('app.display_timezone'))->translatedFormat('j F Y') }}</span></summary>
      <p class="cj-lines" dir="auto">{{ \App\Support\PlainText::withLinks($announcement->text('body')) }}</p>
    </details>
  @endforeach
</x-filament-widgets::widget>
