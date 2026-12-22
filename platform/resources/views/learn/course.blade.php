<x-portal :title="$course->text('title')" :intro="$course->academicYear->text('name')">
  <section class="panel course-top">
    @if ($course->instructors->isNotEmpty())<p><strong>{{ __('Instructor') }}:</strong> {{ $course->instructors->map->text('name')->join(__(', ')) }}</p>@endif
    @if ($course->text('description'))<p>{{ $course->text('description') }}</p>@endif
    @if ($enrollment)<x-progress-bar :enrollment="$enrollment"/>@endif
  </section>
  @forelse ($sections as $section)
    <section class="panel">
      <h2>{{ $section->text('title') }}</h2>
      <ul class="items">
        @foreach ($section->lectures as $lecture)<x-lecture-row :lecture="$lecture"/>@endforeach
      </ul>
    </section>
  @empty
    <section class="panel"><p class="empty">{{ __('No lectures have been published yet.') }}</p></section>
  @endforelse
  @if ($course->materials->isNotEmpty())
    <section class="panel">
      <h2>{{ __('Study materials for the whole course') }}</h2>
      <ul class="items">
        @foreach ($course->materials as $material)<x-material-row :material="$material"/>@endforeach
      </ul>
    </section>
  @endif
</x-portal>
