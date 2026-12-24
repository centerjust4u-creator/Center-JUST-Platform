<x-portal :title="__('Notifications')">
  @if ($notices->isEmpty())
    <section class="panel empty-state"><x-icon name="bell"/><h2>{{ __('Nothing new') }}</h2><p>{{ __('We tell you here when a course opens, a payment is checked, a result is out or somebody answers you.') }}</p></section>
  @else
    @if ($notices->contains(fn ($notice) => $notice->read_at === null))
      <form class="bare read-all" method="post" action="{{ route('learn.notifications.read') }}">@csrf<button class="button plain" type="submit">{{ __('Mark all as read') }}</button></form>
    @endif
    <section class="panel">
      <ul class="items">
        @foreach ($notices as $notice)
          <li @class(['new' => $notice->read_at === null])>
            <x-icon :name="$notice->kind->icon()"/>
            <div>
              <h3><a href="{{ route('learn.notification', $notice) }}"><bdi>{{ $notice->title() }}</bdi></a></h3>
              <p dir="auto">{{ \Illuminate\Support\Str::limit($notice->text(), 160) }}</p>
              <p>{{ $notice->created_at->timezone(config('app.display_timezone'))->translatedFormat('j F Y, g:i a') }}</p>
            </div>
            @if ($notice->read_at === null)<span class="new-mark">{{ __('New') }}</span>@endif
          </li>
        @endforeach
      </ul>
    </section>
    <x-pages :list="$notices"/>
  @endif
</x-portal>
