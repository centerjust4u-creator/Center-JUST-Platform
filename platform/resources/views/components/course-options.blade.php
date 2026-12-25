@props(['courses', 'selected' => null, 'empty'])
<option value="">{{ $empty }}</option>
@foreach ($courses->sortBy(fn ($course) => [$course->academicYear->position, $course->term?->value ?? 'undecided', $course->language === \App\Enums\CourseLanguage::Arabic, $course->position])->groupBy(fn ($course) => $course->yearAndTerm()) as $year => $group)
  <optgroup label="{{ $year }}">
    @foreach ($group as $course)
      <option value="{{ $course->id }}" @selected(old('course_id', $selected) === $course->id)>{{ $course->text('title') }}</option>
    @endforeach
  </optgroup>
@endforeach
