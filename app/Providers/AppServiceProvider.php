<?php

namespace App\Providers;

use App\Auth\UtentiProvider;
use App\Http\Controllers\Filament\RedirectToTenantController;
use App\Http\Responses\LoginResponse;
use App\Support\CurrentAssociation;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Filament\Http\Controllers\RedirectToTenantController as FilamentRedirectToTenantController;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(CurrentAssociation::class);
        $this->app->bind(LoginResponseContract::class, LoginResponse::class);

        // /gestione: chi gestisce più associazioni sceglie quale aprire.
        $this->app->bind(FilamentRedirectToTenantController::class, RedirectToTenantController::class);
    }

    public function boot(): void
    {
        Auth::provider('utenti', fn ($app, array $config) => new UtentiProvider($app['hash'], $config['model']));

        Model::preventLazyLoading(! $this->app->isProduction());

        // Moduli pubblici: al massimo 5 invii al minuto e 20 al giorno per IP.
        RateLimiter::for('moduli', fn (Request $request): array => [
            Limit::perMinute(5)->by($request->ip()),
            Limit::perDay(20)->by($request->ip()),
        ]);
    }
}
