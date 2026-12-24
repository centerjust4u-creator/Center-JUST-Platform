<x-portal :title="$announcement->text('title')">
  <p class="crumbs"><a class="text-link" href="{{ route('learn.announcements') }}">{{ __('All announcements') }}</a><span>{{ $announcement->kind->getLabel() }}</span><span>{{ $announcement->sent_at->timezone(config('app.display_timezone'))->translatedFormat('j F Y, g:i a') }}</span></p>
  <section class="panel written" dir="auto">{{ \App\Support\PlainText::withLinks($announcement->text('body')) }}</section>
</x-portal>
