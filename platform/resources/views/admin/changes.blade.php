<div class="cj-changes">
  <table>
    <thead><tr><th>{{ __('Detail') }}</th><th>{{ __('Before') }}</th><th>{{ __('After') }}</th></tr></thead>
    <tbody>
      @foreach (\App\Filament\Support\AuditText::changes($getRecord()) as $change)
        <tr><td>{{ $change['field'] }}</td><td dir="auto">{{ $change['from'] ?? '-' }}</td><td dir="auto">{{ $change['to'] }}</td></tr>
      @endforeach
    </tbody>
  </table>
</div>
