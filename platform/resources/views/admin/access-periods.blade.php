@php($day = fn ($date) => $date?->translatedFormat('j F Y'))
<div class="cj-changes">
  <table>
    <thead><tr><th>{{ __('First day') }}</th><th>{{ __('Last day') }}</th><th>{{ __('Opened by') }}</th><th>{{ __('Stopped on') }}</th></tr></thead>
    <tbody>
      @foreach ($getRecord()->loadMissing('subscriptions.giver')->subscriptions as $period)
        <tr>
          <td>{{ $day($period->starts_on) }}</td><td>{{ $day($period->ends_on) ?? __('No end date') }}</td>
          <td>{{ $period->giver?->name ?? '-' }}</td><td>{{ $day($period->stopped_at?->timezone(config('app.display_timezone'))) ?? '-' }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
