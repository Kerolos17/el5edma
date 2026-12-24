<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Http\Middleware\RedirectNonAdmin;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Responses\LoginResponse;
use App\Support\InitialsAvatar;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function boot(): void
    {
        $this->app->bind(
            \Filament\Auth\Http\Responses\Contracts\LoginResponse::class,
            LoginResponse::class,
        );
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->defaultAvatarProvider(InitialsAvatar::class)
            // NOTE: Cairo + JetBrains Mono load once via theme.css @import; do NOT
            // re-add ->font() here (it would double-fetch the same Google Fonts CSS).
            ->brandName(fn () => __('auth.system_name'))
            ->brandLogo(asset('images/ministry-mark.png'))
            ->brandLogoHeight('40px')
            ->favicon(asset('images/ministry-mark.png'))
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->defaultThemeMode(ThemeMode::Light)
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('260px')
            ->collapsedSidebarWidth('72px')
            ->maxContentWidth('1400px')
            ->colors([
                'primary' => Color::hex('#0073A3'),
                'danger'  => Color::Rose,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'info'    => Color::Sky,
                'gray'    => Color::Slate,
            ])
            ->pages([
                Dashboard::class,
            ])
            ->discoverResources(
                in: app_path('Filament/Resources'),
                for: 'App\\Filament\\Resources',
            )
            ->discoverPages(
                in: app_path('Filament/Pages'),
                for: 'App\\Filament\\Pages',
            )
            ->discoverWidgets(
                in: app_path('Filament/Widgets'),
                for: 'App\\Filament\\Widgets',
            )
            ->renderHook(
                'panels::head.end',
                fn () => view('filament.pwa-head'),
            )
            ->renderHook(
                'panels::body.end',
                fn () => view('filament.pwa-install-prompt'),
            )
            ->renderHook(
                'panels::topbar.end',
                fn () => view('filament.language-switcher'),
            )
            ->renderHook(
                'panels::topbar.end',
                fn () => view('filament.widgets.notifications-bell-topbar'),
            )
            ->renderHook(
                'panels::topbar.end',
                fn () => view('filament.mobile-search-topbar'),
            )
            ->globalSearch(true)
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->globalSearchDebounce('200ms')

            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                SetLocale::class,
                SecurityHeaders::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                RedirectNonAdmin::class,
            ]);

    }
}
