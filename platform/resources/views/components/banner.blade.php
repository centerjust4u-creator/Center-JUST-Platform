@props(['photo', 'title', 'text' => null])
<section class="banner {{ $photo }}">
  <div class="wrap">
    <h1>{{ $title }}</h1>
    @if ($text)<p>{{ $text }}</p>@endif
    {{ $slot }}
  </div>
</section>
