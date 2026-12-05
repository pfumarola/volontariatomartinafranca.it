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
        'admin', 'gestione', 'login', 'logout', 'livewire', 'filament',
        'storage', 'build', 'css', 'js', 'fonts', 'images', 'vendor',
        'up', 'api', 'sitemap', 'feed', 'wp-admin', 'wp-content',
        'wp-includes', 'wp-login', 'wp-json',
        // Pagine del portale (attuali e previste)
        'il-progetto', 'le-associazioni', 'eventi', 'contatti', 'privacy',
        'cookie', 'cerca', 'category', 'tag', 'author',
        'iscrivi-la-tua-associazione', 'iscriviti-ad-una-associazione',
    ],

];
