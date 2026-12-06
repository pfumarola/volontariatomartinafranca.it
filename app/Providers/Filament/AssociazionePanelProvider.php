<?php

namespace App\Providers\Filament;

use App\Filament\Associazione\Pages\Tenancy\EditAssociationProfile;
use App\Filament\Associazione\Pages\Tenancy\ScegliAssociazione;
use App\Filament\Auth\Login;
use App\Http\Middleware\SetCurrentAssociationFromPanel;
use App\Models\Association;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Pannello delle associazioni: /gestione/{slug}
 * Ogni editor vede e modifica solo i contenuti delle proprie associazioni.
 */
class AssociazionePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('associazione')
            ->path('gestione')
            ->login(Login::class)
            ->brandName('Volontariato Martina Franca')
            ->tenant(Association::class, slugAttribute: 'slug')
            ->tenantProfile(EditAssociationProfile::class)
            // Registrata prima delle rotte /gestione/{slug}: lo slug è riservato.
            ->authenticatedRoutes(function (): void {
                Route::get('scegli-associazione', ScegliAssociazione::class)->name('scegli-associazione');
            })
            ->tenantMiddleware([
                SetCurrentAssociationFromPanel::class,
            ], isPersistent: true)
            ->colors([
                'primary' => Color::hex('#B8361F'),
                'gray' => Color::Stone,
            ])
            ->discoverResources(in: app_path('Filament/Associazione/Resources'), for: 'App\Filament\Associazione\Resources')
            ->discoverPages(in: app_path('Filament/Associazione/Pages'), for: 'App\Filament\Associazione\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Associazione/Widgets'), for: 'App\Filament\Associazione\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->userMenuItems([
                Action::make('pannello-cav')
                    ->label('Pannello CAV')
                    ->url(fn (): string => url('admin'))
                    ->icon(Heroicon::OutlinedCog6Tooth)
                    ->visible(fn (): bool => (bool) auth()->user()?->isSuperAdmin()),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
