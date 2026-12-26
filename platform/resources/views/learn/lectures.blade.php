<x-portal :title="__('Video Lectures')">
  @if ($courses->isEmpty())
    <x-no-courses/>
  @else
    <x-course-filter :courses="$courses" :chosen="$chosen" route="learn.lectures"/>
    @foreach ($shown as $course)
      <section class="panel">
        <h2><x-course-title :course="$course"/></h2>
        <ul class="items">
          @forelse ($items->get($course->id, []) as $lecture)<x-lecture-row :lecture="$lecture"/>@empty<li class="none">{{ __('No lectures have been published yet.') }}</li>@endforelse
        </ul>
      </section>
    @endforeach
  @endif
</x-portal>
