@props(['year', 'courses', 'chosen' => \App\Enums\CourseLanguage::English])
{{-- The two tabs of a year. The element around them has the class "by-language" and one "taught-in-..." part for each language. --}}
<fieldset class="course-tabs">
  <legend>{{ __('Language of the course') }}</legend>
  @foreach (\App\Enums\CourseLanguage::cases() as $choice)
    <label><input type="radio" name="{{ $year->slug }}" value="{{ $choice->value }}" @checked($chosen === $choice)><span>{{ $choice->tab() }} ({{ $courses->where('language', $choice)->count() }})</span></label>
  @endforeach
</fieldset>
