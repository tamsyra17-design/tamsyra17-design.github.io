<?php

namespace App\Providers\Filament;

use App\Filament\Pages\ManageBranding;
use App\Http\Middleware\SetPanelLocale;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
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
            // Staff manage their authenticator app and recovery codes here.
            ->profile()
            // Two-factor sign-in with an authenticator app (Google or Microsoft
            // Authenticator, ...). Required for every admin user: anyone who
            // has not set it up is sent to the setup screen after signing in.
            ->multiFactorAuthentication(
                [
                    AppAuthentication::make()
                        ->brandName('Tamsirat Aleiz Admin')
                        ->recoverable(),
                ],
                isRequired: fn (): bool => (bool) config('auth.admin_mfa_required', true),
            )
            ->authGuard('web')
            ->colors([
                // Matches the storefront's --brand-green token.
                'primary' => Color::hex('#1f4e55'),
            ])
            ->brandLogo(fn (): string => ManageBranding::logoUrl(ManageBranding::ALT_SETTING_KEY)
                ?? ManageBranding::logoUrl(ManageBranding::SETTING_KEY)
                ?? asset('brand/logo.svg'))
            ->darkModeBrandLogo(fn (): string => ManageBranding::logoUrl(ManageBranding::SETTING_KEY)
                ?? asset('brand/logo-white.svg'))
            ->brandLogoHeight('3rem')
            ->favicon(fn (): string => ManageBranding::logoUrl(ManageBranding::SETTING_KEY)
                ?? ManageBranding::logoUrl(ManageBranding::ALT_SETTING_KEY)
                ?? asset('brand/favicon.svg'))
            ->userMenuItems([
                'locale.ar' => Action::make('locale.ar')
                    ->label('العربية')
                    ->url(fn (): string => request()->fullUrlWithQuery(['locale' => 'ar'])),
                'locale.en' => Action::make('locale.en')
                    ->label('English')
                    ->url(fn (): string => request()->fullUrlWithQuery(['locale' => 'en'])),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                // Needs the session, so it must run after StartSession.
                SetPanelLocale::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            // Livewire updates are separate requests: keep the chosen locale.
            ->persistentMiddleware([
                SetPanelLocale::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
