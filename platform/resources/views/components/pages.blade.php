@props(['list'])
{{-- Newer and older pages of a long list. --}}
@if ($list->hasPages())
  <nav class="pages" aria-label="{{ __('Pages') }}">
    @if ($list->previousPageUrl())<a class="button plain" href="{{ $list->previousPageUrl() }}" rel="prev">{{ __('Newer') }}</a>@endif
    @if ($list->nextPageUrl())<a class="button plain" href="{{ $list->nextPageUrl() }}" rel="next">{{ __('Older') }}</a>@endif
  </nav>
@endif
