<x-layout :title="$course->text('title')" :description="$course->text('description')" :private="! $course->isPublic()">
  <x-banner photo="library" :title="$course->text('title')" :text="$course->yearAndTerm()"/>
  <section class="band">
    <div class="wrap split form-split">
      <div class="prose">
        @unless ($course->isPublic())
          <p class="notice bad">{{ __('Only staff can see this page. The course is not published.') }}</p>
        @endunless
        @if ($course->text('description'))
          <h2>{{ __('About this course') }}</h2>
          <p>{{ $course->text('description') }}</p>
        @endif
        <a class="text-link" href="{{ route('courses', array_filter(['language' => $course->language === \App\Enums\CourseLanguage::English ? null : $course->language->value, 'year' => $course->academicYear->slug])) }}">{{ __('Other courses for this year') }}</a>
      </div>
      <div>
        <h2>{{ __('Course details') }}</h2>
        <dl class="facts">
          <dt>{{ __('Subject') }}</dt><dd>{{ $course->subject->text('name') }}</dd>
          @if ($course->term)<dt>{{ __('Term') }}</dt><dd>{{ $course->term->getLabel() }}</dd>@endif
          <dt>{{ __('Language') }}</dt><dd>{{ $course->language->getLabel() }}</dd>
          <dt>{{ __('Instructor') }}</dt><dd>{{ $course->instructors->map->text('name')->join(__(', ')) ?: __('On request') }}</dd>
          <dt>{{ __('Price') }}</dt><dd>{{ $course->price() ?? __('On request') }}</dd>
          <dt>{{ __('Start date') }}</dt><dd>{{ $course->starts_on?->translatedFormat('j F Y') ?? __('On request') }}</dd>
          @if ($course->ends_on)<dt>{{ __('End date') }}</dt><dd>{{ $course->ends_on->translatedFormat('j F Y') }}</dd>@endif
          @if ($course->access_days)<dt>{{ __('Access') }}</dt><dd>{{ __(':count days', ['count' => $course->access_days]) }}</dd>@endif
          <dt>{{ __('Registration') }}</dt><dd>{{ $course->is_enrollment_open ? __('Open') : __('Closed') }}</dd>
        </dl>
        <div class="buttons">
          @if ($course->is_enrollment_open)
            <x-register-link :course="$course" class="button dark">{{ __('Register for this course') }}</x-register-link>
          @endif
          <a class="button plain" href="{{ route('contact', ['course' => $course->slug]) }}">{{ __('Ask a question') }}</a>
        </div>
      </div>
    </div>
  </section>
</x-layout>
