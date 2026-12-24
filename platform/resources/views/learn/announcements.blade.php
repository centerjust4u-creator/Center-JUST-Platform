<x-portal :title="__('Announcements')">
  @if ($announcements->isEmpty())
    <section class="panel empty-state"><x-icon name="megaphone"/><h2>{{ __('No announcements yet') }}</h2><p>{{ __('News from CENTER JUST and from your instructors appears here.') }}</p></section>
  @else
    <section class="panel">
      <ul class="items">
        @foreach ($announcements as $announcement)<x-announcement-row :announcement="$announcement"/>@endforeach
      </ul>
    </section>
    <x-pages :list="$announcements"/>
  @endif
</x-portal>
