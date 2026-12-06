<?php

use App\Enums\ContactRequestType;
use App\Http\Controllers\ContactRequestController;
use App\Http\Controllers\MiniSitoController;
use App\Http\Controllers\PortaleController;
use App\Http\Controllers\SeoController;
use App\Http\Middleware\ResolveMiniSito;
use App\Models\Association;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Portale
|--------------------------------------------------------------------------
|
| Stessi indirizzi del sito WordPress attuale.
|
*/

Route::get('/', [PortaleController::class, 'home'])->name('home');
Route::get('il-progetto', [PortaleController::class, 'progetto'])->name('progetto');
Route::get('le-associazioni', [PortaleController::class, 'associazioni'])->name('associazioni');
Route::get('eventi', [PortaleController::class, 'eventi'])->name('eventi');
Route::get('privacy', [PortaleController::class, 'privacy'])->name('privacy');
Route::permanentRedirect('category/eventi', '/eventi');

// Per i motori di ricerca, generati dai contenuti pubblicati.
Route::get('robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');

/*
|--------------------------------------------------------------------------
| Moduli pubblici
|--------------------------------------------------------------------------
|
| L'invio è limitato (vedi RateLimiter "moduli" in AppServiceProvider).
|
*/

$forms = [
    'iscriviti-ad-una-associazione' => ContactRequestType::Volunteer,
    'iscrivi-la-tua-associazione' => ContactRequestType::AssociationSignup,
    'contatti' => ContactRequestType::Contact,
];

foreach ($forms as $path => $type) {
    Route::get($path, [ContactRequestController::class, 'create'])
        ->defaults('type', $type->value)
        ->name("moduli.{$type->value}");

    Route::post($path, [ContactRequestController::class, 'store'])
        ->defaults('type', $type->value)
        ->middleware('throttle:moduli')
        ->name("moduli.{$type->value}.invia");
}

/*
|--------------------------------------------------------------------------
| Mini siti delle associazioni: /{associazione}/...
|--------------------------------------------------------------------------
|
| Lo slug non può essere uno di quelli riservati (pannelli, portale,
| sistema), così queste rotte non coprono mai /admin, /gestione, ecc.
|
*/

$reserved = implode('|', array_map(fn (string $slug): string => preg_quote($slug, '#'), config('associations.reserved_slugs')));

Route::prefix('{association}')
    ->where(['association' => "(?!(?:{$reserved})(?:/|$))[a-z0-9][a-z0-9-]*"])
    ->middleware(ResolveMiniSito::class)
    ->name('associazione.')
    ->group(function (): void {
        Route::get('/', [MiniSitoController::class, 'home'])->name('home');
        Route::get('chi-siamo', [MiniSitoController::class, 'chiSiamo'])->name('chi-siamo');
        Route::get('eventi', [MiniSitoController::class, 'eventi'])->name('eventi');
        Route::get('galleria', [MiniSitoController::class, 'galleria'])->name('galleria');
        Route::get('documenti', [MiniSitoController::class, 'documenti'])->name('documenti');

        // Il messaggio va all'associazione e al CAV.
        Route::get('contatti', [ContactRequestController::class, 'create'])
            ->defaults('type', ContactRequestType::Contact->value)
            ->name('contatti');

        Route::post('contatti', [ContactRequestController::class, 'store'])
            ->defaults('type', ContactRequestType::Contact->value)
            ->middleware('throttle:moduli')
            ->name('contatti.invia');

        // Vecchio archivio WordPress della categoria "eventi".
        Route::get('category/eventi', fn (Association $association) => redirect($association->url('eventi'), 301));

        // Articoli e pagine libere, come su WordPress.
        Route::get('{slug}', [MiniSitoController::class, 'contenuto'])
            ->where('slug', '[A-Za-z0-9][A-Za-z0-9_-]*')
            ->name('contenuto');
    });
