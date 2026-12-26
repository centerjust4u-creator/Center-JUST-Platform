<?php

namespace App\Filament\Pages;

use App\Enums\Role;
use App\Filament\Support\AdminMenu;
use App\Filament\Widgets\VisitorChart;
use App\Filament\Widgets\VisitorNumbers;
use App\Models\Visit;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** How many people open the website. */
class Visitors extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = AdminMenu::Control;

    protected static ?int $navigationSort = 0;

    public static function canAccess(): bool
    {
        return auth()->user()->hasRole(Role::SuperAdministrator);
    }

    public static function getNavigationLabel(): string
    {
        return __('Website visitors');
    }

    public function getTitle(): string
    {
        return __('Website visitors');
    }

    public function getSubheading(): string
    {
        $first = Visit::firstDay();

        return ($first ? __('Counted since :date.', ['date' => $first->translatedFormat('j F Y')]) : __('Nobody has been counted yet.'))
            .' '.__('Each phone or computer counts once, however many pages it opens. Someone who uses both counts twice. Staff and search robots are not counted.');
    }

    protected function getHeaderWidgets(): array
    {
        return [VisitorNumbers::class, VisitorChart::class];
    }

    public function getHeaderWidgetsColumns(): int
    {
        return 1;
    }
}
