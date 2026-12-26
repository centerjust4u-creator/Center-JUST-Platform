<x-portal :title="__('Welcome, :name', ['name' => $student->user->name])" :intro="$student->academicYear->text('name')">
  <x-payment-news :payments="$payments"/>
  @if ($announcements->isNotEmpty())
    <section class="panel">
      <div class="section-head"><h2>{{ __('Announcements') }}</h2><a class="text-link" href="{{ route('learn.announcements') }}">{{ __('See all') }}</a></div>
      <ul class="items">
        @foreach ($announcements as $announcement)<x-announcement-row :announcement="$announcement"/>@endforeach
      </ul>
    </section>
  @endif
  @if ($enrollments->isEmpty())
    <x-no-courses/>
  @else
    @if ($continue)
      <section class="continue">
        <div>
          <p>{{ __('Continue where you stopped') }}</p>
          <h2>{{ $continue->lecture->text('title') }}</h2>
          <p><x-course-title :course="$continue->lecture->course"/></p>
        </div>
        <a class="button gold" href="{{ route('learn.lecture', $continue->lecture) }}">{{ __('Continue') }}</a>
      </section>
    @endif
    <section>
      <div class="section-head"><h2>{{ __('My Courses') }}</h2><a class="text-link" href="{{ route('learn.courses') }}">{{ __('See all') }}</a></div>
      <div class="cards">
        @foreach ($enrollments as $enrollment)
          <article class="panel">
            <h3><a href="{{ route('learn.course', $enrollment->course) }}"><x-course-title :course="$enrollment->course"/></a></h3>
            <p>{{ $enrollment->course->instructors->map->text('name')->join(__(', ')) }}</p>
            <x-progress-bar :enrollment="$enrollment"/>
          </article>
        @endforeach
      </div>
    </section>
    @if ($exams->isNotEmpty() || $results->isNotEmpty())
      <div class="two">
        <section class="panel">
          <div class="section-head"><h2>{{ __('Coming exams') }}</h2><a class="text-link" href="{{ route('learn.exams') }}">{{ __('See all') }}</a></div>
          <ul class="items">
            @forelse ($exams as $exam)<x-exam-row :exam="$exam"/>@empty<li class="none">{{ __('No exam is planned for you now.') }}</li>@endforelse
          </ul>
        </section>
        <section class="panel">
          <div class="section-head"><h2>{{ __('Newest results') }}</h2><a class="text-link" href="{{ route('learn.results') }}">{{ __('See all') }}</a></div>
          <ul class="items">
            @forelse ($results as $attempt)<x-attempt-row :attempt="$attempt"/>@empty<li class="none">{{ __('No results are out yet.') }}</li>@endforelse
          </ul>
        </section>
      </div>
    @endif
    <div class="two">
      <section class="panel">
        <div class="section-head"><h2>{{ __('Newest lectures') }}</h2><a class="text-link" href="{{ route('learn.lectures') }}">{{ __('See all') }}</a></div>
        <ul class="items">
          @forelse ($recent as $lecture)
            <x-lecture-row :lecture="$lecture" :course="$lecture->course"/>
          @empty
            <li class="none">{{ __('No lectures have been published yet.') }}</li>
          @endforelse
        </ul>
      </section>
      <section class="panel">
        <div class="section-head"><h2>{{ __('Newest study materials') }}</h2><a class="text-link" href="{{ route('learn.materials') }}">{{ __('See all') }}</a></div>
        <ul class="items">
          @forelse ($materials as $material)
            <x-material-row :material="$material" :about="$material->course->text('title')"/>
          @empty
            <li class="none">{{ __('No study materials have been published yet.') }}</li>
          @endforelse
        </ul>
      </section>
    </div>
  @endif
</x-portal>
