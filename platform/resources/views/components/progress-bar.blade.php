@props(['enrollment'])
<div class="meter">
  <progress max="100" value="{{ $enrollment->percent() }}" aria-label="{{ __('Progress') }}"></progress>
  <span>{{ __(':done of :total lectures', ['done' => $enrollment->lectures_done, 'total' => $enrollment->lectures_total]) }}</span>
</div>
