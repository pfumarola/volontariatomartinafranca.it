<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Testo scritto con l'editor del pannello (Chi siamo, articoli, pagine).
 *
 * Gli editor delle associazioni non sono amministratori: prima di mostrare
 * il loro HTML sul portale si tolgono script, gestori di eventi e attributi
 * pericolosi, lasciando la formattazione normale.
 */
class TestoRicco
{
    protected static ?HtmlSanitizer $sanitizer = null;

    public static function render(?string $html): HtmlString
    {
        if (blank($html)) {
            return new HtmlString('');
        }

        return new HtmlString(static::sanitizer()->sanitize($html));
    }

    public static function isEmpty(?string $html): bool
    {
        return trim(strip_tags((string) $html, '<img>')) === '';
    }

    protected static function sanitizer(): HtmlSanitizer
    {
        return static::$sanitizer ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig)
                ->allowSafeElements()
                ->allowRelativeLinks()
                ->allowRelativeMedias()
                ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
                ->allowMediaSchemes(['https', 'http'])
                ->forceAttribute('a', 'rel', 'noopener noreferrer')
                ->withMaxInputLength(500_000)
        );
    }
}
