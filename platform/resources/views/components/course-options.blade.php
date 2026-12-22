@props(['courses', 'selected' => null, 'empty'])
<option value="">{{ $empty }}</option>
@foreach ($courses->groupBy(fn ($course) => $course->academicYear->text('name')) as $year => $group)
  <optgroup label="{{ $year }}">
    @foreach ($group as $course)
      <option value="{{ $course->id }}" @selected(old('course_id', $selected) === $course->id)>{{ $course->text('title') }}</option>
    @endforeach
  </optgroup>
@endforeach
