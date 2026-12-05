<?php

/*
|--------------------------------------------------------------------------
| Migrazione dal WordPress multisito
|--------------------------------------------------------------------------
|
| Usato solo da `php artisan migrazione:wordpress`. Il comando legge il
| database WordPress dalla connessione "wordpress" (config/database.php)
| e i file dalla cartella uploads del vecchio sito.
|
*/

return [

    'prefisso_tabelle' => env('WP_DB_PREFIX', 'wp_'),

    'uploads' => env('WP_UPLOADS_PATH'),

    // Domini del vecchio sito: i link verso questi host diventano interni.
    'domini' => ['volontariatomartinafranca.it', 'www.volontariatomartinafranca.it'],

    // Siti del multisito da non migrare (decisione dell'utente, 5 dic 2026).
    // I loro vecchi indirizzi vengono rediretti dove indicato.
    'esclusi' => [
        'minisitoclone' => '/',
        'ser-avetrana' => '/le-associazioni',
    ],

    // Pagine del portale (sito 1) da copiare nel nuovo sito.
    'pagine_portale' => ['il-progetto', 'privacy'],

    // Ambito proposto per ogni associazione: si applica solo se il campo è
    // vuoto, quindi una scelta fatta nel pannello non viene sovrascritta.
    // Le associazioni non elencate restano senza ambito (da scegliere nel pannello).
    'ambiti' => [
        'amardown' => 'sociale',
        'amici-del-soccorso' => 'sanitario',
        'amici-della-sicurezza-terra-delle-gravine' => 'protezione-civile',
        'angeli-dei-randagi' => 'animali',
        'ato' => 'sanitario',
        'auser' => 'sociale',
        'castrummartinae' => 'cultura',
        'cavmartinafranca' => 'sociale',
        'cittadinanza-attiva' => 'cittadinanza',
        'emervolmanduriaodv' => 'protezione-civile',
        'gruppo-volontariato-vincenziano' => 'sociale',
        'misericordia' => 'sanitario',
        'moto-club-san-martino' => 'sport',
        'movimento-shalom' => 'sociale',
        'pro-loco-martina-franca' => 'cultura',
        'sermartina' => 'sanitario',
        'unicef-martina-franca' => 'sociale',
        'unitalsi-martina-franca' => 'sanitario',
    ],

];
