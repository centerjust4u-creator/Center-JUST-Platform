<x-layout :title="__('Our Instructors')" :description="__('Experienced legal instructors for English Section students.')">
  <x-banner photo="campus" :title="__('Our Instructors')" :text="__('Experienced legal instructors for English Section students.')"/>
  <section class="band">
    @if ($instructors->isNotEmpty())
      <div class="wrap people">
        @foreach ($instructors as $instructor)
          <article>
            @if ($instructor->photo_path)<img class="photo" src="{{ $instructor->photoUrl() }}" width="600" height="600" loading="lazy" alt="{{ $instructor->text('name') }}">@endif
            <h2>{{ $instructor->text('name') }}</h2>
            <p>{{ $instructor->text('bio') }}</p>
            @if ($instructor->courses->isNotEmpty())
              <h3>{{ __('Courses taught by :name', ['name' => $instructor->text('name')]) }}</h3>
              @foreach ($instructor->courses as $course)
                <div><a class="text-link" href="{{ route('course', $course) }}"><x-course-title :course="$course"/></a>@if ($course->language === \App\Enums\CourseLanguage::Arabic) <small>({{ __('Taught in Arabic') }})</small>@endif</div>
              @endforeach
            @endif
          </article>
        @endforeach
      </div>
    @else
      <div class="wrap split">
        <div class="prose">
          <h2>{{ __('Who will teach you') }}</h2>
          <p>{{ __('Instructor profiles are not published here yet. Choose your subject and ask us: we will tell you who teaches it.') }}</p>
          <p>{{ __('You can ask before you register.') }}</p>
        </div>
        <ul class="rows">
          @foreach ($courses as $course)
            <li><div><h3><x-course-title :course="$course"/></h3><p>{{ $course->academicYear->text('name') }}</p></div><a class="text-link" href="{{ route('contact', ['topic' => 'instructor', 'course' => $course->slug]) }}">{{ __('Ask who teaches it') }}</a></li>
          @endforeach
        </ul>
      </div>
    @endif
  </section>
  <x-closing :title="__('Ready to start?')" :text="__('Create your account, or ask us a question first.')" :button="__('Register Now')" :href="route('register')"/>
</x-layout>
