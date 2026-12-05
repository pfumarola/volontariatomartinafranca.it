<?php

/*
|--------------------------------------------------------------------------
| Portale pubblico
|--------------------------------------------------------------------------
|
| Testi e recapiti fissi del portale (intestazione, piè di pagina, pagina
| contatti). I recapiti vuoti non vengono mostrati.
|
*/

return [

    'nome' => 'Volontariato in rete',
    'luogo' => 'Martina Franca',

    'cav' => [
        'nome' => 'CAV Martina Franca',
        'descrizione' => 'Coordinamento Associazioni di Volontariato',
        'sede' => env('CAV_SEDE', 'Casa del Volontariato'),
        'indirizzo' => env('CAV_INDIRIZZO'),
        'telefono' => env('CAV_TELEFONO'),
        'email' => env('CAV_EMAIL'),
        'facebook' => env('CAV_FACEBOOK'),
    ],

    'csv' => [
        'nome' => 'CSV Taranto',
        'descrizione' => 'Centro Servizi per il Volontariato',
        'sito' => env('CSV_SITO', 'https://www.csvtaranto.it'),
    ],

    // Enti che sostengono il progetto, mostrati nel piè di pagina.
    'sostenitori' => ['CSV Taranto', 'Città di Martina Franca'],

    // Numero di eventi e articoli per pagina negli archivi.
    'per_pagina' => 12,

];
