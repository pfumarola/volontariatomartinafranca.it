<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Slug riservati
    |--------------------------------------------------------------------------
    |
    | I mini siti vivono su /{slug}/, accanto alle pagine del portale e ai
    | percorsi di sistema. Questi slug non possono essere assegnati a
    | un'associazione per evitare conflitti di routing.
    |
    */

    'reserved_slugs' => [
        // Pannelli e sistema
        'admin', 'gestione', 'scegli-associazione', 'login', 'logout', 'livewire', 'filament',
        'storage', 'build', 'css', 'js', 'fonts', 'images', 'vendor',
        'up', 'api', 'sitemap', 'feed', 'wp-admin', 'wp-content',
        'wp-includes', 'wp-login', 'wp-json',
        // Pagine del portale (attuali e previste)
        'il-progetto', 'le-associazioni', 'eventi', 'contatti', 'privacy',
        'cookie', 'cerca', 'category', 'tag', 'author',
        'iscrivi-la-tua-associazione', 'iscriviti-ad-una-associazione',
    ],

    /*
    |--------------------------------------------------------------------------
    | Slug riservati dentro un mini sito
    |--------------------------------------------------------------------------
    |
    | Articoli e pagine libere vivono su /{associazione}/{slug}, come oggi su
    | WordPress. Questi slug sono le sezioni fisse del mini sito e non
    | possono essere usati da un articolo o da una pagina.
    |
    */

    'reserved_content_slugs' => [
        'chi-siamo', 'eventi', 'notizie', 'galleria', 'documenti', 'contatti',
        'diventa-volontario', 'category', 'tag', 'page', 'feed', 'cerca',
        'wp-admin', 'wp-content', 'wp-login',
    ],

    /*
    |--------------------------------------------------------------------------
    | Email del CAV
    |--------------------------------------------------------------------------
    |
    | Riceve una copia di ogni richiesta dai moduli pubblici
    | (aspiranti volontari, iscrizione associazioni, contatti).
    |
    */

    'cav_email' => env('CAV_EMAIL'),

];
