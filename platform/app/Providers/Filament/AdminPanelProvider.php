<?php

namespace App\Providers\Filament;

use App\Filament\Support\InitialsAvatar;
use App\Http\Middleware\BlockDeactivatedUsers;
use Filament\Actions\Action;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Schemas\Schema;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;

/** The administration pages at /admin. Staff sign in on the same page as students. */
class AdminPanelProvider extends PanelProvider
{
    /** The logo's blue and navy. Buttons use the middle shades, so those are all the same royal blue. */
    private const BLUE = [
        50 => '#f0f4f9', 100 => '#dfe8f2', 200 => '#bfd0e3', 300 => '#8fadcb', 400 => '#10365c', 500 => '#10365c',
        600 => '#10365c', 700 => '#0c2a49', 800 => '#0a223c', 900 => '#071b36', 950 => '#051325',
    ];

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->strictAuthorization()
            ->colors(['primary' => self::BLUE, 'warning' => Color::hex('#b7841f')])
            ->font('DM Sans', url: fn () => asset('css/admin.css').'?v='.filemtime(public_path('css/admin.css')), provider: LocalFontProvider::class)
            ->brandName('CENTER JUST')
            ->brandLogo(fn () => view('admin.logo'))
            ->brandLogoHeight('2.75rem')
            ->favicon(fn () => asset('assets/icon.png'))
            ->darkMode(false)
            ->globalSearch(false)
            ->defaultAvatarProvider(InitialsAvatar::class)
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->pages([Dashboard::class])
            ->userMenuItems([
                Action::make('account')->label(fn () => __('My Account'))->icon(Heroicon::OutlinedUserCircle)->url(fn () => route('account')),
                Action::make('website')->label(fn () => __('View the website'))->icon(Heroicon::OutlinedGlobeAlt)->url(fn () => route('home'), shouldOpenInNewTab: true),
            ])
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, fn () => view('admin.language'))
            ->databaseTransactions()
            ->unsavedChangesAlerts()
            ->middleware(['web', DisableBladeIconComponents::class, DispatchServingFilamentEvent::class])
            ->authMiddleware([
                Authenticate::class,
                AuthenticateSession::class,
                BlockDeactivatedUsers::class,
                EnsureEmailIsVerified::class,
            ], isPersistent: true);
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
