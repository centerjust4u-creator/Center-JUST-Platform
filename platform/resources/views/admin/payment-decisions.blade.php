<div class="cj-changes">
  <table>
    <thead><tr><th>{{ __('Decision') }}</th><th>{{ __('Decided by') }}</th><th>{{ __('Date') }}</th><th>{{ __('Reason') }}</th></tr></thead>
    <tbody>
      @foreach ($getRecord()->decisions as $decision)
        <tr>
          <td>{{ $decision->decision->getLabel() }}</td><td>{{ $decision->decider->name }}</td>
          <td>{{ $decision->created_at->timezone(config('app.display_timezone'))->translatedFormat('j F Y, g:i a') }}</td><td dir="auto">{{ $decision->explanation() ?? '-' }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
