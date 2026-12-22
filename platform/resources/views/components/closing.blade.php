@props(['title', 'text', 'button', 'href'])
<section class="closing">
  <div class="wrap">
    <div>
      <h2>{{ $title }}</h2>
      <p>{{ $text }}</p>
    </div>
    <a class="button gold" href="{{ $href }}">{{ $button }}</a>
  </div>
</section>
