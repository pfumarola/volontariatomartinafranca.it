<?php

namespace App\Support\Wordpress;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * Copia i file dalla cartella uploads di WordPress al disco "public"
 * del nuovo sito, con percorsi stabili: rilanciando l'importazione lo
 * stesso file finisce sempre nello stesso posto e non viene duplicato.
 *
 *   uploads/sites/8/2023/01/foto.jpg  =>  associazioni/{id}/wp/2023/01/foto.jpg
 *   uploads/2020/02/logo.png (portale) =>  portale/wp/2020/02/logo.png
 *
 * Per ogni file registra il redirect dal vecchio indirizzo pubblico.
 */
class Media
{
    protected Filesystem $disco;

    /** @var array<string, string> vecchio percorso => nuovo percorso pubblico */
    public array $redirect = [];

    /** @var array<string, true> file di uploads usati (relativi a uploads/) */
    public array $necessari = [];

    /** @var array<string, true> file non trovati in uploads */
    public array $mancanti = [];

    /** @var array<int, string> blog => slug (percorso del mini sito) */
    protected array $slugSiti = [];

    public int $copiati = 0;

    /**
     * @param  string|null  $uploads  cartella "uploads" del vecchio sito
     * @param  bool  $copia  false per una prova senza file
     */
    public function __construct(
        protected Sorgente $sorgente,
        protected ?string $uploads,
        protected bool $copia = true,
    ) {
        $this->disco = Storage::disk('public');
        $this->uploads = $uploads ? rtrim($uploads, '/') : null;
    }

    /**
     * @param  array<int, string>  $slug
     */
    public function siti(array $slug): void
    {
        $this->slugSiti = $slug;
    }

    /**
     * Importa un allegato WordPress per id. Restituisce il percorso sul
     * disco public, o null se l'allegato non esiste.
     */
    public function allegato(int $blog, int $id, string $destinazione): ?string
    {
        $allegato = $this->sorgente->allegato($blog, $id);

        if (! $allegato || ! $allegato->file) {
            return null;
        }

        return $this->file($blog, $allegato->file, $destinazione);
    }

    /**
     * Importa un file di uploads indicato dal suo URL (link o immagine nel
     * testo). Restituisce il percorso sul disco public, o null se l'URL non
     * è un file del vecchio sito.
     */
    public function url(string $url, string $destinazione): ?string
    {
        $file = $this->daUrl($url);

        return $file ? $this->file($file[0], $file[1], $destinazione) : null;
    }

    /**
     * @return array{0: int, 1: string}|null [blog, percorso relativo]
     */
    public function daUrl(string $url): ?array
    {
        $percorso = rawurldecode((string) parse_url(html_entity_decode($url), PHP_URL_PATH));

        if (! preg_match('#/wp-content/uploads/(?:sites/(\d+)/)?(.+)$#', $percorso, $m)) {
            return null;
        }

        // Nel multisito il percorso del sito ("/aida/") precede wp-content.
        return [$m[1] !== '' ? (int) $m[1] : 1, $m[2]];
    }

    public function pubblico(string $percorso): string
    {
        return '/storage/'.ltrim($percorso, '/');
    }

    protected function file(int $blog, string $relativo, string $destinazione): ?string
    {
        $relativo = ltrim($relativo, '/');
        $relativo = $this->originale($blog, $relativo);
        $sorgente = ($blog === 1 ? '' : "sites/{$blog}/").$relativo;
        $finale = trim($destinazione, '/').'/wp/'.$relativo;

        $this->necessari[$sorgente] = true;

        $vecchio = '/'.ltrim(($blog === 1 ? '' : ($this->slugSiti[$blog] ?? '').'/').'wp-content/uploads/'.$sorgente, '/');
        $this->redirect[$vecchio] ??= $this->pubblico($finale);

        if (! $this->copia) {
            return $finale;
        }

        $percorsoSorgente = $this->uploads.'/'.$sorgente;

        if (! $this->uploads || ! is_file($percorsoSorgente)) {
            $this->mancanti[$sorgente] = true;

            return $this->disco->exists($finale) ? $finale : null;
        }

        if (! $this->disco->exists($finale) || $this->disco->size($finale) !== filesize($percorsoSorgente)) {
            $stream = fopen($percorsoSorgente, 'rb');
            $this->disco->writeStream($finale, $stream);

            if (is_resource($stream)) {
                fclose($stream);
            }

            $this->copiati++;
        }

        return $finale;
    }

    /**
     * Nel testo WordPress mette spesso le miniature (foto-300x200.jpg):
     * si importa l'originale, se esiste.
     */
    protected function originale(int $blog, string $relativo): string
    {
        if (! preg_match('/^(.+)-\d+x\d+(\.[A-Za-z0-9]+)$/', $relativo, $m)) {
            return $relativo;
        }

        // Da WordPress 5.3 l'originale delle foto grandi è "foto-scaled.jpg".
        foreach ([$m[1].$m[2], $m[1].'-scaled'.$m[2]] as $candidato) {
            $sorgente = $this->uploads.'/'.($blog === 1 ? '' : "sites/{$blog}/").$candidato;

            if (($this->uploads && is_file($sorgente)) || $this->sorgente->esisteAllegato($blog, $candidato)) {
                return $candidato;
            }
        }

        return $relativo;
    }
}
