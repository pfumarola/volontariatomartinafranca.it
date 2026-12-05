<?php

use App\Enums\ContactRequestType;
use App\Http\Controllers\ContactRequestController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

/*
|--------------------------------------------------------------------------
| Moduli pubblici
|--------------------------------------------------------------------------
|
| Stessi indirizzi del sito WordPress dove esistevano. L'invio è limitato
| (vedi RateLimiter "moduli" in AppServiceProvider).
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

// Contatti del mini sito: il messaggio va all'associazione e al CAV.
Route::get('{association}/contatti', [ContactRequestController::class, 'create'])
    ->defaults('type', ContactRequestType::Contact->value)
    ->name('associazione.contatti');

Route::post('{association}/contatti', [ContactRequestController::class, 'store'])
    ->defaults('type', ContactRequestType::Contact->value)
    ->middleware('throttle:moduli')
    ->name('associazione.contatti.invia');
