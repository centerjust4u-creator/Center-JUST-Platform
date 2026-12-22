@props(['years', 'selected' => null])
<option value="">{{ __('Choose your year') }}</option>
@foreach ($years as $year)
  <option value="{{ $year->id }}" @selected(old('academic_year_id', $selected) === $year->id)>{{ $year->text('name') }}</option>
@endforeach
