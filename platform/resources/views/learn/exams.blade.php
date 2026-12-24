<x-portal :title="__('Online Exams')">
  @if (! $hasCourses && $finished->isEmpty())
    <x-no-courses/>
  @else
    @foreach ([[__('Open now'), $open, __('No exam is open for you now.')], [__('Coming later'), $later, null], [__('Finished'), $finished, null]] as [$title, $exams, $none])
      @if ($exams->isNotEmpty() || $none)
        <section class="panel">
          <h2>{{ $title }}</h2>
          <ul class="items">
            @forelse ($exams as $exam)<x-exam-row :exam="$exam"/>@empty<li class="none">{{ $none }}</li>@endforelse
          </ul>
        </section>
      @endif
    @endforeach
  @endif
</x-portal>
