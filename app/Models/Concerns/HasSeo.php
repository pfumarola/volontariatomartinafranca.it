<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Storage;

/**
 * Campi SEO facoltativi (titolo, descrizione, parole chiave, immagine
 * social, noindex). Vuoti = il sito usa i valori del contenuto.
 *
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property string|null $seo_keywords
 * @property string|null $seo_image
 * @property bool $noindex
 */
trait HasSeo
{
    public const SEO_FIELDS = ['seo_title', 'seo_description', 'seo_keywords', 'seo_image', 'noindex'];

    public function initializeHasSeo(): void
    {
        $this->mergeFillable(self::SEO_FIELDS);
        $this->mergeCasts(['noindex' => 'boolean']);
    }

    public function seoImageUrl(): ?string
    {
        return filled($this->seo_image) ? Storage::disk('public')->url($this->seo_image) : null;
    }
}
