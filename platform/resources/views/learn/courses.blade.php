<x-portal :title="__('My Courses')">
  <x-payment-news :payments="$payments"/>
  @if ($enrollments->isEmpty())
    <x-no-courses/>
  @else
    <div class="cards">
      @foreach ($enrollments as $enrollment)
        @php($course = $enrollment->course)
        @php($renew = $course->acceptsPayments() && $enrollment->canBeRenewed())
        <article class="panel">
          <p class="tag">{{ $enrollment->state()->getLabel() }}</p>
          <h2>@if ($enrollment->isOpen())<a href="{{ route('learn.course', $course) }}"><x-course-title :course="$course"/></a>@else<x-course-title :course="$course"/>@endif</h2>
          <dl class="facts">
            <dt>{{ __('Subject') }}</dt><dd>{{ $course->subjectName() }}</dd>
            @if ($course->term)<dt>{{ __('Term') }}</dt><dd>{{ $course->term->getLabel() }}</dd>@endif
            <dt>{{ __('Language') }}</dt><dd>{{ $course->language->getLabel() }}</dd>
            @if ($course->instructors->isNotEmpty())<dt>{{ __('Instructor') }}</dt><dd>{{ $course->instructors->map->text('name')->join(__(', ')) }}</dd>@endif
            <dt>{{ __('Content') }}</dt><dd>{{ __(':lectures lectures, :materials study materials', ['lectures' => $enrollment->lectures_total, 'materials' => $enrollment->materials_total]) }}</dd>
            @if ($enrollment->state() === \App\Enums\AccessState::Upcoming)
              <dt>{{ __('First day') }}</dt><dd>{{ $enrollment->firstDay()->translatedFormat('j F Y') }}</dd>
            @elseif ($enrollment->lastDay())
              <dt>{{ __('Last day') }}</dt><dd>{{ $enrollment->lastDay()->translatedFormat('j F Y') }}</dd>
            @endif
          </dl>
          <x-progress-bar :enrollment="$enrollment"/>
          @if ($enrollment->isOpen())
            <a class="button dark" href="{{ route('learn.course', $course) }}">{{ __('Open the course') }}</a>
            @if ($renew)<a class="text-link" href="{{ route('learn.join', $course) }}">{{ __('Get more time') }}</a>@endif
          @elseif ($renew)
            <a class="button dark" href="{{ route('learn.join', $course) }}">{{ __('Pay to open it again') }}</a>
          @elseif ($enrollment->state() !== \App\Enums\AccessState::Upcoming)
            <a class="button plain" href="{{ route('contact', ['course' => $course->slug]) }}">{{ __('Ask us to open it again') }}</a>
          @endif
        </article>
      @endforeach
    </div>
  @endif
</x-portal>
