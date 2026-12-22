@php
    $overview = $analysis->overview();
    $percent = fn (?float $value) => $value === null ? '-' : round($value, 1).'%';
    $lists = $overview['papers'] ? [
        [__('By exam'), $analysis->exams()], [__('By subject'), $analysis->subjects()], [__('By chapter'), $analysis->chapters()],
        [__('By topic'), $analysis->topics()], [__('Over time'), $analysis->months()], [__('By student'), $analysis->students()],
    ] : [];
@endphp
<div class="cj-analysis">
  <dl class="cj-figures">
    @foreach ([[__('Marked papers'), $overview['papers']], [__('Students'), $overview['students']], [__('Average score'), $percent($overview['average'])], [__('Pass rate'), $percent($overview['passed'])]] as [$label, $value])
      <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
    @endforeach
  </dl>
  @if (! $lists)
    <p class="cj-empty">{{ __('No marked papers fit this choice yet.') }}</p>
  @endif
  @foreach ($lists as [$title, $rows])
    @continue($rows->isEmpty())
    <section>
      <h2>{{ $title }}</h2>
      <div class="cj-changes">
        <table>
          <thead><tr>
            <th>{{ __('Name') }}</th><th class="cj-bar-cell">{{ __('Average score') }}</th>
            <th>{{ isset($rows[0]['papers']) ? __('Papers') : __('Answers') }}</th>
            @isset($rows[0]['passed'])<th>{{ __('Pass rate') }}</th>@endisset
          </tr></thead>
          <tbody>
            @foreach ($rows as $row)
              <tr>
                <td>{{ $row['name'] }}</td>
                <td class="cj-bar-cell"><span class="cj-bar"><progress max="100" value="{{ round($row['average'], 1) }}" aria-hidden="true"></progress><b>{{ $percent($row['average']) }}</b></span></td>
                <td>{{ $row['papers'] ?? $row['answers'] }}</td>
                @isset($row['passed'])<td>{{ $percent($row['passed']) }}</td>@endisset
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>
  @endforeach
</div>
