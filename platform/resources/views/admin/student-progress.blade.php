@php
    $enrollment = $getRecord();
    $sections = $enrollment->course->sections()->with(['lectures' => fn ($query) => $query->published()
        ->with(['progress' => fn ($query) => $query->where('student_id', $enrollment->student_id)])])->get()->filter(fn ($section) => $section->lectures->isNotEmpty());
    $day = fn ($date) => $date->timezone(config('app.display_timezone'))->translatedFormat('j F Y, g:i a');
@endphp
<div class="cj-changes">
  <table>
    <thead><tr><th>{{ __('Lecture') }}</th><th>{{ __('State') }}</th><th>{{ __('When') }}</th></tr></thead>
    <tbody>
      @forelse ($sections as $section)
        <tr><th colspan="3">{{ $section->text('title') }}</th></tr>
        @foreach ($section->lectures as $lecture)
          @php($progress = $lecture->progress->first())
          <tr>
            <td>{{ $lecture->text('title') }}</td>
            <td>{{ $progress?->completed_at ? __('Completed') : ($progress ? __('Started') : __('Not opened')) }}</td>
            <td>{{ $progress ? $day($progress->completed_at ?? $progress->updated_at) : '-' }}</td>
          </tr>
        @endforeach
      @empty
        <tr><td colspan="3">{{ __('No lectures have been published yet.') }}</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
