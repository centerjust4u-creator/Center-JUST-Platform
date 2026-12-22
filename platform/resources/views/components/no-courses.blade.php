{{-- For a student who has no open course. --}}
<section class="panel empty-state">
  <x-icon name="book"/>
  <h2>{{ __('You have no open course yet') }}</h2>
  <p>{{ __('Ask for a place in a course. When the center confirms it, the course opens here and you receive an email.') }}</p>
  <div class="buttons">
    <a class="button dark" href="{{ route('account') }}#place">{{ __('Ask for a place in a course') }}</a>
    <a class="button plain" href="{{ route('courses') }}">{{ __('See all courses') }}</a>
  </div>
</section>
