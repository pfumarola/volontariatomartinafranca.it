<?php

use App\Support\TestiPortale;
use Illuminate\Support\HtmlString;

if (! function_exists('testo')) {
    /**
     * Testo del portale modificabile dal pannello (vedi App\Support\TestiPortale).
     *
     * @param  array<string, string|int>  $segnaposto
     */
    function testo(string $chiave, array $segnaposto = []): string
    {
        return TestiPortale::testo($chiave, $segnaposto);
    }
}

if (! function_exists('testo_html')) {
    /**
     * Come testo(), con *evidenza* e [link](url).
     *
     * @param  array<string, string|int>  $segnaposto
     */
    function testo_html(string $chiave, array $segnaposto = [], bool $forte = false): HtmlString
    {
        return TestiPortale::html($chiave, $segnaposto, $forte);
    }
}
