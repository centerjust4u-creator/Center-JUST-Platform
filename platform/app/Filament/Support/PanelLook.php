<?php

namespace App\Filament\Support;

use App\Http\Middleware\BlockDeactivatedUsers;
use Filament\Actions\Action;
use Filament\Enums\ThemeMode;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;

/** The look, menu and sign-in rules shared by the administration and the instructor pages. */
class PanelLook
{
    /** The logo's blue and navy. Buttons use the middle shades, so those are all the same royal blue. */
    private const BLUE = [
        50 => '#f0f4f9', 100 => '#dfe8f2', 200 => '#bfd0e3', 300 => '#8fadcb', 400 => '#10365c', 500 => '#10365c',
        600 => '#10365c', 700 => '#0c2a49', 800 => '#0a223c', 900 => '#071b36', 950 => '#051325',
    ];

    public static function apply(Panel $panel): Panel
    {
        return $panel
            ->strictAuthorization()
            ->colors(['primary' => self::BLUE, 'warning' => Color::hex('#b7841f')])
            ->font('DM Sans', url: fn () => asset('css/admin.css').'?v='.filemtime(public_path('css/admin.css')), provider: LocalFontProvider::class)
            ->brandName('CENTER JUST')
            ->brandLogo(fn () => view('admin.logo'))
            ->brandLogoHeight('2.75rem')
            ->favicon(fn () => asset('assets/icon.png'))
            ->defaultThemeMode(ThemeMode::Light)
            ->globalSearch(false)
            ->defaultAvatarProvider(InitialsAvatar::class)
            ->userMenuItems([
                Action::make('account')->label(fn () => __('My Account'))->icon(Heroicon::OutlinedUserCircle)->url(fn () => route('account')),
                Action::make('website')->label(fn () => __('View the website'))->icon(Heroicon::OutlinedGlobeAlt)->url(fn () => route('home'), shouldOpenInNewTab: true),
            ])
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, fn () => view('admin.language'))
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, fn () => view('admin.my-name', ['place' => 'cj-in-bar']))
            ->renderHook(PanelsRenderHook::TOPBAR_AFTER, fn () => view('admin.my-name', ['place' => 'cj-under-bar']))
            ->renderHook(PanelsRenderHook::SCRIPTS_BEFORE, fn () => view('admin.scripts'))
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
}
