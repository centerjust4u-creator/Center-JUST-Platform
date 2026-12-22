@props(['material', 'about' => null])
<li>
  <x-icon name="file"/>
  <div>
    <h3>{{ $material->text('title') }}</h3>
    <p><bdi>{{ strtoupper($material->type()) }} · {{ Number::fileSize($material->size_bytes) }}</bdi>@if ($about) · {{ $about }}@endif</p>
  </div>
  <span class="row-links">
    @if ($material->canBeViewed())<a class="text-link" href="{{ route('learn.material', $material) }}" target="_blank" rel="noopener">{{ __('Read') }}<span class="sr">: {{ $material->text('title') }}</span></a>@endif
    @if ($material->can_download)<a class="text-link" href="{{ route('learn.material.download', $material) }}">{{ __('Download') }}<span class="sr">: {{ $material->text('title') }}</span></a>@endif
  </span>
</li>
