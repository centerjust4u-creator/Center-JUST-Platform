<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Visitors;
use App\Models\Visit;
use Carbon\CarbonImmutable;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

/** The bars on the page "Website visitors": each day of a month, or each month of a year. */
class VisitorChart extends ChartWidget
{
    /** Readable on the white and on the dark page. */
    private const BLUE = '#2a78d6';

    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '300px';

    public ?string $filter = 'days';

    public static function canView(): bool
    {
        return Visitors::canAccess();
    }

    public function getHeading(): string
    {
        return $this->filter === 'months' ? __('Visitors each month') : __('Visitors each day');
    }

    protected function getFilters(): array
    {
        return ['days' => __('Last 30 days'), 'months' => __('Last 12 months')];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $bars = $this->bars();

        return [
            'labels' => array_keys($bars),
            'datasets' => [[
                'label' => __('Visitors'),
                'data' => array_values($bars),
                'backgroundColor' => self::BLUE,
                'hoverBackgroundColor' => self::BLUE,
                'borderWidth' => 0,
                'borderRadius' => 4,
                'maxBarThickness' => 24,
            ]],
        ];
    }

    /** @return array<string, int|null> null for the time before counting began, which is not the same as nobody */
    private function bars(): array
    {
        $today = Visit::today();
        $first = Visit::firstDay() ?? $today;
        $bars = [];
        if ($this->filter === 'months') {
            for ($month = $today->startOfMonth()->subMonths(11); $month <= $today; $month = $month->addMonth()) {
                $bars[$month->translatedFormat('M Y')] = $month->endOfMonth() < $first ? null : Visit::visitors($month, $month->endOfMonth());
            }

            return $bars;
        }
        $from = $today->subDays(29);
        $counts = Visit::where('day', '>=', $from->toDateString())->groupBy('day')->selectRaw('day, count(*) as visitors')
            ->toBase()->get()->mapWithKeys(fn ($row) => [CarbonImmutable::parse($row->day)->toDateString() => (int) $row->visitors]);
        for ($day = $from; $day <= $today; $day = $day->addDay()) {
            $bars[$day->translatedFormat('j M')] = $day < $first ? null : $counts->get($day->toDateString(), 0);
        }

        return $bars;
    }

    protected function getOptions(): RawJs
    {
        $arabic = app()->getLocale() === 'ar';
        $rtl = $arabic ? 'true' : 'false';
        $side = $arabic ? 'right' : 'left';

        // The colour and font of the page, which the axes do not take by themselves. The colour changes with dark mode.
        $ticks = 'color: (context) => context.chart.options.color, font: (context) => ({ family: context.chart.options.font.family })';

        return RawJs::make(<<<JS
            {
                plugins: { legend: { display: false }, tooltip: { rtl: $rtl, displayColors: false } },
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: { reverse: $rtl, grid: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 12, $ticks } },
                    y: { position: '$side', beginAtZero: true, suggestedMax: 5, ticks: { precision: 0, $ticks } },
                },
            }
        JS);
    }

    /** The same numbers as text, for people who listen to the page. */
    public function getChartAssistiveContent(): string
    {
        return collect($this->bars())->whereNotNull()->map(fn (int $visitors, string $time) => "$time: $visitors")->implode('. ');
    }
}
