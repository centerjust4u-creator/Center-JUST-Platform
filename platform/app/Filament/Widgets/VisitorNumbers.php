<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Visitors;
use App\Models\Visit;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

/** The numbers on the page "Website visitors". */
class VisitorNumbers extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return Visitors::canAccess();
    }

    protected function getStats(): array
    {
        $today = Visit::today();

        return [
            Stat::make(__('Today'), Number::format(Visit::visitors($today)))
                ->description(__('Yesterday: :count', ['count' => Number::format(Visit::visitors($today->subDay(), $today->subDay()))])),
            Stat::make(__('Last 7 days'), Number::format(Visit::visitors($today->subDays(6)))),
            Stat::make(__('Last 30 days'), Number::format(Visit::visitors($today->subDays(29)))),
            Stat::make(__('Since counting began'), Number::format(Visit::visitors())),
        ];
    }
}
