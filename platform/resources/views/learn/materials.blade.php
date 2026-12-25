<x-portal :title="__('Study Materials')">
  @if ($courses->isEmpty())
    <x-no-courses/>
  @else
    <x-course-filter :courses="$courses" :chosen="$chosen" route="learn.materials"/>
    @foreach ($shown as $course)
      <section class="panel">
        <h2><x-course-title :course="$course"/></h2>
        <ul class="items">
          @forelse ($items->get($course->id, collect()) as $material)
            <x-material-row :material="$material" :about="$material->lecture?->text('title')"/>
          @empty
            <li class="none">{{ __('No study materials have been published yet.') }}</li>
          @endforelse
        </ul>
      </section>
    @endforeach
  @endif
</x-portal>
