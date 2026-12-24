{{-- For a student who has no open course. --}}
<section class="panel empty-state">
  <x-icon name="book"/>
  <h2>{{ __('You have no open course yet') }}</h2>
  <p>{{ __('Choose a course to join it. When the center confirms your place, the course opens here and you receive an email.') }}</p>
  <div class="buttons">
    <a class="button dark" href="{{ route('courses') }}">{{ __('See all courses') }}</a>
  </div>
</section>
