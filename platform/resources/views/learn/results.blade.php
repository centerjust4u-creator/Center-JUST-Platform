<x-portal :title="__('My Results')">
  <section class="panel">
    <ul class="items">
      @forelse ($attempts as $attempt)
        <x-attempt-row :attempt="$attempt"/>
      @empty
        <li class="none">{{ __('Your results appear here after you have taken an exam.') }}</li>
      @endforelse
    </ul>
    @if ($attempts->hasPages())
      <nav class="lecture-bar" aria-label="{{ __('Pages') }}">
        @if ($attempts->previousPageUrl())<a class="button plain" rel="prev" href="{{ $attempts->previousPageUrl() }}">{{ __('Newer') }}</a>@endif
        @if ($attempts->nextPageUrl())<a class="button plain" rel="next" href="{{ $attempts->nextPageUrl() }}">{{ __('Older') }}</a>@endif
      </nav>
    @endif
  </section>
</x-portal>
