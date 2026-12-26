<?php

namespace App\Providers\Filament;

use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('DIEM V')
            ->favicon(asset('favicon.png'))
            ->colors([
                // the brand's ladrillo #bb3e18 is the button shade (600, white text 5.5:1), naranja #db573c is 500;
                // Filament's generated 600 is lighter, fails contrast, and buttons fall back to a pale salmon
                'primary' => array_replace(Color::hex('#bb3e18'), [
                    500 => 'oklch(0.625 0.171 33.3)',
                    600 => 'oklch(0.539 0.168 36.3)',
                    700 => 'oklch(0.470 0.148 36.3)',
                    800 => 'oklch(0.410 0.125 36.3)',
                ]),
                // «needs attention» (audios por revisar) in the brand's naranja instead of amber
                'warning' => Color::hex('#db573c'),
                // the brand's greys: Gris #ECECEC is the page (50), Gris oscuro #474747 the text (950);
                // 500 (#686868) keeps 4.7:1 on Gris for muted text
                'gray' => [
                    50 => '#ececec',
                    100 => '#e1e1e1',
                    200 => '#d2d2d2',
                    300 => '#bdbdbd',
                    400 => '#999999',
                    500 => '#686868',
                    600 => '#5e5e5e',
                    700 => '#565656',
                    800 => '#4f4f4f',
                    900 => '#4b4b4b',
                    950 => '#474747',
                ],
            ])
            ->font('General Sans', provider: LocalFontProvider::class)
            ->darkMode(false)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->navigationGroups(['Comunidad', 'Contenido', 'Configuración'])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
