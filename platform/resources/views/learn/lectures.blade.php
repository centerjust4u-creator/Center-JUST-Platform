<x-portal :title="__('Video Lectures')">
  @if ($courses->isEmpty())
    <x-no-courses/>
  @else
    <x-course-filter :courses="$courses" :chosen="$chosen" route="learn.lectures"/>
    @foreach ($shown as $course)
      <section class="panel">
        <h2><x-course-title :course="$course"/></h2>
        @forelse ($items->get($course->id, collect())->groupBy('course_section_id') as $lectures)
          <h3 class="group">{{ $lectures->first()->section->text('title') }}</h3>
          <ul class="items">
            @foreach ($lectures as $lecture)<x-lecture-row :lecture="$lecture"/>@endforeach
          </ul>
        @empty
          <p class="empty">{{ __('No lectures have been published yet.') }}</p>
        @endforelse
      </section>
    @endforeach
  @endif
</x-portal>
