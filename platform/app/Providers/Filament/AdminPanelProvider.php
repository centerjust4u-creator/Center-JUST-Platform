<?php

namespace App\Providers\Filament;

use App\Filament\Support\PanelLook;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Schemas\Schema;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Tables\Table;

/** The administration pages at /admin. Staff sign in on the same page as students. */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return PanelLook::apply($panel)
            ->default()
            ->id('admin')
            ->path('admin')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->pages([Dashboard::class]);
    }

    public function boot(): void
    {
        FilamentTimezone::set(config('app.display_timezone'));
        Schema::configureUsing(fn (Schema $schema) => $schema
            ->defaultDateDisplayFormat('j F Y')
            ->defaultDateTimeDisplayFormat('j F Y, g:i a'));
        Table::configureUsing(fn (Table $table) => $table
            ->defaultDateDisplayFormat('j F Y')
            ->defaultDateTimeDisplayFormat('j F Y, g:i a')
            ->paginationPageOptions([10, 25, 50, 100])
            ->defaultPaginationPageOption(25));
    }
}
