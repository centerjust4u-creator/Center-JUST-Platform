@props(['items'])
<ol class="steps">
  @foreach ($items as $title => $text)
    <li><h3>{{ $title }}</h3><p>{{ $text }}</p></li>
  @endforeach
</ol>
