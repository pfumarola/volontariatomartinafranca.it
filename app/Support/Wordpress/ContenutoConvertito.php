<?php

namespace App\Support\Wordpress;

/**
 * Risultato della conversione di un contenuto WordPress.
 */
final class ContenutoConvertito
{
    /**
     * @param  list<int>  $galleria  id degli allegati delle gallerie trovate nel testo
     * @param  string|null  $mappa  URL dell'iframe di Google Maps, se presente
     */
    public function __construct(
        public readonly string $html,
        public readonly array $galleria = [],
        public readonly ?string $mappa = null,
    ) {}

    public function testo(): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['<br>', '</p>', '</li>'], ["\n", "\n", "\n"], $this->html)), ENT_QUOTES | ENT_HTML5)));
    }
}
