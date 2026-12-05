<?php

namespace App\Support\Wordpress;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Lettura del database WordPress multisito (solo lettura).
 *
 * Il sito 1 usa le tabelle "wp_posts", gli altri "wp_{id}_posts".
 * Degli utenti legge solo nome, email, hash della password e ruoli;
 * mai gli invii dei moduli.
 */
class Sorgente
{
    protected Connection $db;

    /** @var array<string, array<int, array<string, string>>> */
    protected array $metaCache = [];

    /** @var array<string, array<int, object>> */
    protected array $allegatiCache = [];

    public function __construct(string $connessione = 'wordpress', protected string $prefisso = 'wp_')
    {
        $this->db = DB::connection($connessione);
    }

    public function tabella(int $blog, string $nome): string
    {
        return $blog === 1 ? $this->prefisso.$nome : $this->prefisso.$blog.'_'.$nome;
    }

    protected function query(int $blog, string $nome): Builder
    {
        return $this->db->table($this->tabella($blog, $nome));
    }

    /**
     * @return Collection<int, object{blog_id: int, path: string, slug: string}>
     */
    public function siti(): Collection
    {
        return $this->db->table($this->prefisso.'blogs')
            ->where('deleted', 0)
            ->orderBy('blog_id')
            ->get(['blog_id', 'path'])
            ->map(function (object $sito): object {
                $sito->blog_id = (int) $sito->blog_id;
                $sito->slug = trim($sito->path, '/');

                return $sito;
            });
    }

    public function opzione(int $blog, string $nome): ?string
    {
        $valore = $this->query($blog, 'options')->where('option_name', $nome)->value('option_value');

        return $valore === null ? null : (string) $valore;
    }

    /**
     * Opzione serializzata da PHP (es. codevz_theme_options).
     */
    public function opzioneArray(int $blog, string $nome): array
    {
        $valore = static::deserializza($this->opzione($blog, $nome));

        return is_array($valore) ? $valore : [];
    }

    /**
     * @return Collection<int, object>
     */
    public function contenuti(int $blog, string $tipo, array $stati = ['publish']): Collection
    {
        return $this->query($blog, 'posts')
            ->where('post_type', $tipo)
            ->whereIn('post_status', $stati)
            ->orderBy('menu_order')
            ->orderBy('post_date')
            ->orderBy('ID')
            ->get(['ID', 'post_name', 'post_title', 'post_content', 'post_excerpt', 'post_status', 'post_date', 'post_modified', 'post_parent', 'menu_order']);
    }

    public function contenuto(int $blog, int $id): ?object
    {
        return $this->query($blog, 'posts')->where('ID', $id)->first();
    }

    /**
     * Tutti i meta di un contenuto (per chiave, primo valore).
     *
     * @return array<string, string>
     */
    public function meta(int $blog, int $id): array
    {
        $chiave = $blog.':'.$id;

        return $this->metaCache[$chiave] ??= $this->query($blog, 'postmeta')
            ->where('post_id', $id)
            ->orderBy('meta_id')
            ->get(['meta_key', 'meta_value'])
            ->reduce(function (array $meta, object $riga): array {
                $meta[$riga->meta_key] ??= (string) $riga->meta_value;

                return $meta;
            }, []);
    }

    /**
     * Allegato (attachment) con il suo percorso relativo in uploads.
     *
     * @return object{ID: int, post_title: string, post_mime_type: string, post_date: string, file: string|null}|null
     */
    public function allegato(int $blog, int $id): ?object
    {
        if (! array_key_exists($blog, $this->allegatiCache)) {
            $file = $this->query($blog, 'postmeta')->where('meta_key', '_wp_attached_file')->pluck('meta_value', 'post_id');

            $this->allegatiCache[$blog] = $this->query($blog, 'posts')
                ->where('post_type', 'attachment')
                ->get(['ID', 'post_title', 'post_mime_type', 'post_date', 'post_parent', 'guid'])
                ->each(function (object $a) use ($file): void {
                    $a->ID = (int) $a->ID;
                    $a->file = isset($file[$a->ID]) ? (string) $file[$a->ID] : null;
                })
                ->keyBy('ID')
                ->all();
        }

        return $this->allegatiCache[$blog][$id] ?? null;
    }

    /**
     * C'è un allegato con questo percorso relativo in uploads?
     */
    public function esisteAllegato(int $blog, string $file): bool
    {
        $this->allegato($blog, 0);

        foreach ($this->allegatiCache[$blog] as $allegato) {
            if ($allegato->file === $file) {
                return true;
            }
        }

        return false;
    }

    /**
     * Id dei termini (categorie) di un contenuto, per tassonomia.
     *
     * @return list<string> slug dei termini
     */
    public function termini(int $blog, int $id, string $tassonomia): array
    {
        return $this->query($blog, 'term_relationships as r')
            ->join($this->tabella($blog, 'term_taxonomy').' as tt', 'tt.term_taxonomy_id', '=', 'r.term_taxonomy_id')
            ->join($this->tabella($blog, 'terms').' as t', 't.term_id', '=', 'tt.term_id')
            ->where('r.object_id', $id)
            ->where('tt.taxonomy', $tassonomia)
            ->pluck('t.slug')
            ->all();
    }

    /**
     * Id delle pagine presenti nei menu di navigazione del sito.
     *
     * @return list<int>
     */
    public function pagineNeiMenu(int $blog): array
    {
        $voci = $this->query($blog, 'posts')
            ->where('post_type', 'nav_menu_item')
            ->where('post_status', 'publish')
            ->pluck('ID');

        if ($voci->isEmpty()) {
            return [];
        }

        $meta = $this->query($blog, 'postmeta')
            ->whereIn('post_id', $voci)
            ->whereIn('meta_key', ['_menu_item_object', '_menu_item_object_id'])
            ->get(['post_id', 'meta_key', 'meta_value'])
            ->groupBy('post_id');

        return $meta
            ->filter(fn (Collection $righe): bool => $righe->firstWhere('meta_key', '_menu_item_object')?->meta_value === 'page')
            ->map(fn (Collection $righe): int => (int) $righe->firstWhere('meta_key', '_menu_item_object_id')?->meta_value)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Utenti del network con i loro ruoli per sito.
     *
     * @return Collection<int, object{ID: int, user_login: string, user_email: string, user_pass: string, display_name: string, ruoli: array<int, list<string>>}>
     */
    public function utenti(): Collection
    {
        $ruoli = $this->db->table($this->prefisso.'usermeta')
            ->where('meta_key', 'like', $this->prefisso.'%capabilities')
            ->get(['user_id', 'meta_key', 'meta_value'])
            ->groupBy('user_id');

        $prefisso = preg_quote($this->prefisso, '/');

        return $this->db->table($this->prefisso.'users')
            ->where('user_status', 0)
            ->orderBy('ID')
            ->get(['ID', 'user_login', 'user_email', 'user_pass', 'display_name'])
            ->each(function (object $utente) use ($ruoli, $prefisso): void {
                $utente->ID = (int) $utente->ID;
                $utente->ruoli = [];

                foreach ($ruoli[$utente->ID] ?? [] as $riga) {
                    if (! preg_match('/^'.$prefisso.'(?:(\d+)_)?capabilities$/', $riga->meta_key, $m)) {
                        continue;
                    }

                    $capacita = static::deserializza($riga->meta_value);
                    $blog = ($m[1] ?? '') !== '' ? (int) $m[1] : 1;
                    $utente->ruoli[$blog] = is_array($capacita) ? array_keys(array_filter($capacita)) : [];
                }
            });
    }

    /**
     * Login dei super admin del network.
     *
     * @return list<string>
     */
    public function superAdmin(): array
    {
        $valore = static::deserializza($this->db->table($this->prefisso.'sitemeta')->where('meta_key', 'site_admins')->value('meta_value'));

        return is_array($valore) ? array_values(array_map('strval', $valore)) : [];
    }

    /**
     * unserialize() tollerante: i dump a volte hanno lunghezze sbagliate
     * dopo un cerca-e-sostituisci sugli URL.
     */
    public static function deserializza(?string $valore): mixed
    {
        if ($valore === null || $valore === '' || ! preg_match('/^[aObis]:/', $valore)) {
            return $valore;
        }

        $risultato = @unserialize(trim($valore), ['allowed_classes' => false]);

        if ($risultato === false && $valore !== 'b:0;') {
            $corretto = preg_replace_callback('/s:\d+:"(.*?)";/s', fn (array $m): string => 's:'.strlen($m[1]).':"'.$m[1].'";', $valore);
            $risultato = @unserialize(trim($corretto), ['allowed_classes' => false]);
        }

        return $risultato === false ? null : $risultato;
    }
}
