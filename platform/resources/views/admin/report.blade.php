@php
    use App\Reports\Column;
    $show = fn (mixed $value, Column $type) => match (true) {
        $value === null || $value === '' => '-',
        is_string($value) => $value,
        $type === Column::Date => $value->translatedFormat('j F Y'),
        $type === Column::Moment => $value->timezone(config('app.display_timezone'))->translatedFormat('j F Y, g:i a'),
        $type === Column::Money => number_format($value, 2),
        $type === Column::Percent => round($value, 1).'%',
        default => (string) $value,
    };
    $types = $report->types();
@endphp
<section class="cj-report">
  <div>
    <h2>{{ $type->getLabel() }}</h2>
    <p class="cj-small">{{ $type->explanation() }}</p>
  </div>
  @if ($rows->isEmpty())
    <p class="cj-empty">{{ __('Nothing fits this choice.') }}</p>
  @else
    <div class="cj-changes">
      <table>
        <thead><tr>@foreach ($report->columns as [$name, $column])<th @class(['number' => $column->isNumber()])>{{ $name }}</th>@endforeach</tr></thead>
        <tbody>
          @foreach ($rows as $row)
            <tr>@foreach ($row as $index => $value)<td @class(['number' => $types[$index]->isNumber()])><bdi>{{ $show($value, $types[$index]) }}</bdi></td>@endforeach</tr>
          @endforeach
        </tbody>
        @if ($report->totals)
          <tfoot><tr>@foreach ($report->totals as $index => $value)<td @class(['number' => $types[$index]->isNumber()])>{{ $show($value, $types[$index]) }}</td>@endforeach</tr></tfoot>
        @endif
      </table>
    </div>
    @if ($more)<p class="cj-small">{{ __('Only the first :count rows are shown here. The downloaded file has all of them.', ['count' => $shown]) }}</p>@endif
  @endif
</section>
