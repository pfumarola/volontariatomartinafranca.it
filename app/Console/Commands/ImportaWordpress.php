<?php

namespace App\Console\Commands;

use App\Enums\ActivityArea;
use App\Enums\AssociationRole;
use App\Enums\PostType;
use App\Enums\PublicationStatus;
use App\Models\Association;
use App\Models\Document;
use App\Models\Gallery;
use App\Models\Page;
use App\Models\PortalPage;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\User;
use App\Support\Wordpress\ContenutoConvertito;
use App\Support\Wordpress\Convertitore;
use App\Support\Wordpress\Media;
use App\Support\Wordpress\Sorgente;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Importa i contenuti del vecchio WordPress multisito.
 *
 * Si può rilanciare quante volte serve: ogni record importato è collegato
 * al contenuto WordPress di origine (tabella wordpress_imports), quindi un
 * secondo giro aggiorna invece di duplicare. Degli account porta nome, email,
 * ruolo e hash della password; non legge mai gli invii dei moduli.
 * Vedi docs/migrazione-wordpress.md.
 */
class ImportaWordpress extends Command
{
    protected $signature = 'migrazione:wordpress
        {--uploads= : Cartella "uploads" del vecchio sito (predefinita: WP_UPLOADS_PATH)}
        {--solo=* : Importa solo queste associazioni (slug del mini sito)}
        {--senza-file : Non copia i file: utile per una prima prova e per avere l\'elenco dei file necessari}
        {--senza-utenti : Non importa gli account}
        {--connessione=wordpress : Connessione al database WordPress}';

    protected $description = 'Importa associazioni, pagine, articoli, documenti, gallerie e media dal vecchio WordPress';

    /** Sezioni fisse del mini sito: le loro pagine WordPress non diventano pagine libere. */
    protected const PAGINE_FISSE = ['chi-siamo', 'contatti', 'galleria', 'documenti'];

    protected const MESI = ['gennaio' => 1, 'febbraio' => 2, 'marzo' => 3, 'aprile' => 4, 'maggio' => 5, 'giugno' => 6, 'luglio' => 7, 'agosto' => 8, 'settembre' => 9, 'ottobre' => 10, 'novembre' => 11, 'dicembre' => 12];

    protected Sorgente $wp;

    protected Media $media;

    /** @var array<int, string> blog => slug del mini sito */
    protected array $siti = [];

    /** @var array<int, array<string, string>> blog => [vecchio slug => nuovo slug] di articoli e pagine */
    protected array $slug = [];

    /** @var array<int, int> blog => id della pagina iniziale */
    protected array $paginaIniziale = [];

    /** @var array<string, array{0: string, 1: string}> vecchio percorso => [nuovo, origine] */
    protected array $redirect = [];

    /** @var list<string> */
    protected array $avvisi = [];

    /** @var array<string, array<string, int>> */
    protected array $conteggi = [];

    public function handle(): int
    {
        try {
            DB::connection($this->option('connessione'))->getPdo();
        } catch (Throwable $e) {
            $this->error('Non riesco a collegarmi al database WordPress ('.$this->option('connessione').'): '.$e->getMessage());
            $this->line('Imposta WP_DB_HOST, WP_DB_DATABASE, WP_DB_USERNAME e WP_DB_PASSWORD nel file .env.');

            return self::FAILURE;
        }

        $uploads = $this->option('uploads') ?: config('migrazione.uploads');
        $copia = ! $this->option('senza-file');

        if ($copia && (! $uploads || ! is_dir($uploads))) {
            $this->error('Cartella uploads non trovata. Indicala con --uploads=/percorso/uploads oppure usa --senza-file.');

            return self::FAILURE;
        }

        $this->wp = new Sorgente($this->option('connessione'), config('migrazione.prefisso_tabelle'));
        $this->media = new Media($this->wp, $uploads, $copia);

        $esclusi = config('migrazione.esclusi');
        $solo = array_filter((array) $this->option('solo'));

        foreach ($this->wp->siti() as $sito) {
            if ($sito->blog_id === 1 || isset($esclusi[$sito->slug])) {
                continue;
            }

            $this->siti[$sito->blog_id] = $sito->slug;
        }

        $this->media->siti($this->siti);

        foreach ($esclusi as $slug => $destinazione) {
            $this->aggiungiRedirect("/{$slug}/*", $destinazione, 'sito escluso');
        }

        $daImportare = array_filter($this->siti, fn (string $slug): bool => $solo === [] || in_array($slug, $solo, true));

        foreach ($this->siti as $blog => $slug) {
            $this->pianificaSlug($blog);
        }

        if ($solo === []) {
            $this->importaPortale();
        }

        foreach ($daImportare as $blog => $slug) {
            $this->components->task("{$slug}", fn () => $this->importaSito($blog, $slug));
        }

        if (! $this->option('senza-utenti')) {
            $this->components->task('account', fn () => $this->importaUtenti());
        }

        $this->salvaRedirect();
        $this->scriviRapporto($copia);

        return self::SUCCESS;
    }

    /*
    |--------------------------------------------------------------------------
    | Portale
    |--------------------------------------------------------------------------
    */

    protected function importaPortale(): void
    {
        $convertitore = $this->convertitore(1, 'portale');

        foreach ($this->wp->contenuti(1, 'page') as $pagina) {
            if (! in_array($pagina->post_name, config('migrazione.pagine_portale'), true)) {
                continue;
            }

            $testo = $convertitore->converti($pagina->post_content, galleriaInline: true);

            $this->salva(1, (int) $pagina->ID, PortalPage::class, ['slug' => $pagina->post_name], [
                'slug' => $pagina->post_name,
                'title' => $this->testoSemplice($pagina->post_title),
                'body' => $testo->html,
            ]);

            $this->conta('portale', 'pagine');
        }

        $this->aggiungiRedirect('/homepage', '/', 'portale');
        $this->aggiungiRedirect('/blog/*', '/eventi', 'portale');
        $this->aggiungiRedirect('/category/*', '/eventi', 'portale');
    }

    /*
    |--------------------------------------------------------------------------
    | Mini siti
    |--------------------------------------------------------------------------
    */

    protected function importaSito(int $blog, string $slug): void
    {
        $association = $this->importaAssociazione($blog, $slug);
        $destinazione = 'associazioni/'.$association->id;

        $this->importaArticoli($blog, $association, $destinazione);
        $this->importaGallerie($blog, $association, $destinazione);
        $this->importaPagine($blog, $association, $destinazione);

        // Vecchi indirizzi senza equivalente esatto.
        $this->aggiungiRedirect("/{$slug}/download/*", "/{$slug}/documenti", $slug);
        $this->aggiungiRedirect("/{$slug}/galleria/cat/*", "/{$slug}/galleria", $slug);
        $this->aggiungiRedirect("/{$slug}/category/*", "/{$slug}/eventi", $slug);
        $this->aggiungiRedirect("/{$slug}/feed", "/{$slug}/eventi", $slug);
    }

    protected function importaAssociazione(int $blog, string $slug): Association
    {
        $nome = $this->testoSemplice($this->wp->opzione($blog, 'blogname') ?: Str::headline($slug));
        $pagine = $this->wp->contenuti($blog, 'page')->keyBy('post_name');
        $iniziale = $this->wp->contenuto($blog, $this->paginaIniziale[$blog] ?? 0);

        $esistente = $this->trova($blog, 0, Association::class) ?? Association::query()->where('slug', $slug)->first();
        $association = $esistente ?? new Association(['slug' => $slug, 'name' => $nome, 'is_published' => true]);

        if (! $association->exists) {
            $association->save();
        }

        $destinazione = 'associazioni/'.$association->id;
        $convertitore = $this->convertitore($blog, $destinazione);

        $chiSiamo = $pagine->has('chi-siamo') ? $convertitore->converti($pagine['chi-siamo']->post_content, galleriaInline: true) : null;
        $home = $iniziale ? $convertitore->converti($iniziale->post_content, galleriaInline: true) : null;
        $contatti = $pagine->has('contatti') ? $this->contatti($pagine['contatti']->post_content, $convertitore) : [];

        // Mini siti mai completati: la pagina Contatti è ancora quella del
        // modello "minisitoclone" (indirizzo e email finti).
        if (str_contains(strtolower(implode(' ', array_map('strval', $contatti))), 'clone')) {
            $contatti = [];
            $this->avvisi[] = "{$slug}: la pagina Contatti è ancora quella del modello, recapiti non importati.";
        }

        // "Chi siamo" ancora quello del modello: meglio vuoto che finto.
        if ($chiSiamo && preg_match('/Nome associazione|\.{4}|associazioneclone/i', $chiSiamo->testo())) {
            $chiSiamo = null;
            $this->avvisi[] = "{$slug}: \"Chi siamo\" è ancora il testo d'esempio del modello, non importato.";
        }

        if ($home && preg_match('/Nome associazione|\.{4}|associazioneclone/i', $home->testo())) {
            $home = null;
        }

        // I campi importati vengono sempre riscritti (anche a vuoto), così un
        // secondo giro rispecchia il WordPress attuale.
        $dati = [
            'name' => $nome,
            'about' => $chiSiamo?->html ?: null,
            'short_description' => $this->descrizioneBreve($home, $chiSiamo),
            'logo' => $this->logo($blog, $slug, $destinazione),
        ];

        foreach (['address', 'phone', 'email', 'website', 'facebook_url', 'instagram_url', 'latitude', 'longitude'] as $campo) {
            $dati[$campo] = $contatti[$campo] ?? null;
        }

        $ambito = config("migrazione.ambiti.{$slug}");

        if ($association->activity_area === null && $ambito && ActivityArea::tryFrom($ambito)) {
            $dati['activity_area'] = $ambito;
        }

        $association->fill($dati)->save();
        $this->ricorda($blog, 0, $association);

        if (! isset($contatti['email']) && ! isset($contatti['phone'])) {
            $this->avvisi[] = "{$slug}: nessun telefono o email trovato nella pagina Contatti.";
        }

        if (! isset($dati['activity_area']) && $association->activity_area === null) {
            $this->avvisi[] = "{$slug}: ambito da scegliere nel pannello.";
        }

        if ($iniziale) {
            $vecchio = $iniziale->post_name ?: 'homepage';
            $this->aggiungiRedirect("/{$slug}/{$vecchio}", "/{$slug}", $slug);
        }

        return $association;
    }

    protected function importaArticoli(int $blog, Association $association, string $destinazione): void
    {
        $convertitore = $this->convertitore($blog, $destinazione);

        foreach ($this->wp->contenuti($blog, 'post') as $articolo) {
            $meta = $this->wp->meta($blog, (int) $articolo->ID);
            $testo = $convertitore->converti($articolo->post_content);
            $slug = $this->slug[$blog]['post:'.$articolo->ID];
            $titolo = $this->testoSemplice($articolo->post_title);

            // Galleria: immagini di [vc_gallery] nel testo + galleria del tema.
            $idGalleria = array_values(array_unique([...$testo->galleria, ...$this->galleriaTema($meta)]));
            $galleria = array_values(array_filter(array_map(fn (int $id) => $this->media->allegato($blog, $id, $destinazione), $idGalleria)));

            $copertina = isset($meta['_thumbnail_id']) ? $this->media->allegato($blog, (int) $meta['_thumbnail_id'], $destinazione) : null;
            $evento = in_array('eventi', $this->wp->termini($blog, (int) $articolo->ID, 'category'), true);

            $this->salva($blog, (int) $articolo->ID, Post::class, ['association_id' => $association->id, 'slug' => $slug], [
                'association_id' => $association->id,
                'type' => $evento ? PostType::Event : PostType::News,
                'title' => $titolo,
                'slug' => $slug,
                'excerpt' => $this->testoSemplice($articolo->post_excerpt) ?: null,
                'body' => $testo->html,
                'featured_image' => $copertina,
                'gallery' => $galleria ?: null,
                'status' => PublicationStatus::Published,
                'published_at' => $this->data($articolo->post_date),
                'event_starts_at' => $evento ? $this->dataNelTitolo($titolo) : null,
            ]);

            $this->conta($association->slug, 'articoli');
        }
    }

    protected function importaGallerie(int $blog, Association $association, string $destinazione): void
    {
        $convertitore = $this->convertitore($blog, $destinazione);
        $ordine = 0;

        foreach ($this->wp->contenuti($blog, 'portfolio')->sortByDesc('post_date') as $voce) {
            $meta = $this->wp->meta($blog, (int) $voce->ID);
            $testo = $convertitore->converti($voce->post_content);
            $ids = array_values(array_unique([...$this->galleriaTema($meta), ...$testo->galleria]));

            if ($ids === [] && isset($meta['_thumbnail_id'])) {
                $ids = [(int) $meta['_thumbnail_id']];
            }

            $immagini = array_values(array_filter(array_map(fn (int $id) => $this->media->allegato($blog, $id, $destinazione), $ids)));
            $vecchio = "/{$association->slug}/galleria/".rawurldecode($voce->post_name);

            if ($immagini === []) {
                $this->aggiungiRedirect($vecchio, "/{$association->slug}/galleria", $association->slug);

                continue;
            }

            $slug = $this->slugLibero(Str::slug(rawurldecode($voce->post_name)) ?: 'galleria-'.$voce->ID, fn (string $s) => Gallery::withoutAssociationScope()
                ->where('association_id', $association->id)
                ->where('slug', $s)
                ->whereKeyNot($this->trova($blog, (int) $voce->ID, Gallery::class)?->id ?? 0)
                ->exists());

            $this->salva($blog, (int) $voce->ID, Gallery::class, ['association_id' => $association->id, 'slug' => $slug], [
                'association_id' => $association->id,
                'title' => $this->testoSemplice($voce->post_title),
                'slug' => $slug,
                'description' => $testo->testo() ?: null,
                'images' => $immagini,
                'taken_on' => $this->data($voce->post_date)?->toDateString(),
                'is_published' => true,
                'sort_order' => $ordine++,
            ]);

            $this->aggiungiRedirect($vecchio, "/{$association->slug}/galleria", $association->slug);
            $this->conta($association->slug, 'gallerie');
        }
    }

    protected function importaPagine(int $blog, Association $association, string $destinazione): void
    {
        $convertitore = $this->convertitore($blog, $destinazione);
        $nelMenu = $this->wp->pagineNeiMenu($blog);
        $pagine = $this->wp->contenuti($blog, 'page');

        foreach ($pagine as $pagina) {
            $meta = $this->wp->meta($blog, (int) $pagina->ID);

            // Allegati di "Download Attachments" (di solito sulla pagina Documenti).
            $this->importaDocumenti($blog, $association, $destinazione, $meta['_da_attachments'] ?? null);

            if ((int) $pagina->ID === ($this->paginaIniziale[$blog] ?? 0) || in_array($pagina->post_name, static::PAGINE_FISSE, true)) {
                continue;
            }

            $slug = $this->slug[$blog]['page:'.$pagina->ID];
            $testo = $convertitore->converti($pagina->post_content, galleriaInline: true);

            $this->salva($blog, (int) $pagina->ID, Page::class, ['association_id' => $association->id, 'slug' => $slug], [
                'association_id' => $association->id,
                'title' => $this->testoSemplice($pagina->post_title),
                'slug' => $slug,
                'body' => $testo->html,
                'status' => PublicationStatus::Published,
                'show_in_menu' => in_array((int) $pagina->ID, $nelMenu, true),
                'sort_order' => (int) $pagina->menu_order,
            ]);

            $this->conta($association->slug, 'pagine');
        }
    }

    protected function importaDocumenti(int $blog, Association $association, string $destinazione, ?string $allegati): void
    {
        $allegati = Sorgente::deserializza($allegati);

        if (! is_array($allegati)) {
            return;
        }

        $ordine = 0;

        foreach ($allegati as $voce) {
            if (! is_array($voce) || ! empty($voce['file_exclude'])) {
                continue;
            }

            $id = (int) ($voce['file_id'] ?? 0);
            $allegato = $this->wp->allegato($blog, $id);
            $file = $allegato ? $this->media->allegato($blog, $id, $destinazione) : null;

            if (! $file) {
                $this->avvisi[] = "{$association->slug}: documento {$id} senza file, saltato.";

                continue;
            }

            $this->salva($blog, $id, Document::class, ['association_id' => $association->id, 'file' => $file], [
                'association_id' => $association->id,
                'title' => trim(str_replace('_', ' ', $this->testoSemplice($allegato->post_title))) ?: basename($file),
                'file' => $file,
                'original_name' => basename($allegato->file),
                'document_date' => $this->data($voce['file_date'] ?? $allegato->post_date)?->toDateString(),
                'is_published' => true,
                'sort_order' => $ordine++,
            ]);

            $this->conta($association->slug, 'documenti');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Account
    |--------------------------------------------------------------------------
    */

    /**
     * Super admin del network => super admin; editor o amministratori di un
     * mini sito => editor di quell'associazione. Gli altri (es. solo sul sito
     * modello) vengono saltati. La password resta quella di WordPress finché
     * l'utente non entra la prima volta (vedi App\Auth\UtentiProvider).
     */
    protected function importaUtenti(): void
    {
        $superAdmin = $this->wp->superAdmin();
        $associazioni = Association::query()->whereIn('slug', $this->siti)->pluck('id', 'slug');

        foreach ($this->wp->utenti() as $utente) {
            $email = mb_strtolower(trim($utente->user_email));
            $admin = in_array($utente->user_login, $superAdmin, true);
            $collegate = [];

            // Il super admin vede già tutte le associazioni.
            foreach ($admin ? [] : $utente->ruoli as $blog => $ruoli) {
                $slug = $this->siti[$blog] ?? null;

                if ($slug && isset($associazioni[$slug]) && array_intersect($ruoli, ['administrator', 'editor', 'author'])) {
                    $collegate[] = $associazioni[$slug];
                }
            }

            if (! $admin && $collegate === []) {
                $this->avvisi[] = "account {$utente->user_login}: nessuna associazione importata collegata, saltato.";

                continue;
            }

            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->avvisi[] = "account {$utente->user_login}: email non valida, saltato.";

                continue;
            }

            $user = $this->trova(0, $utente->ID, User::class);
            $nuovo = false;

            if (! $user) {
                $user = User::query()->where('email', $email)->first();

                if ($user) {
                    $this->avvisi[] = "account {$utente->user_login}: esisteva già con la stessa email, password lasciata com'era.";
                } else {
                    $user = new User;
                    $nuovo = true;
                }
            }

            $user->fill([
                'name' => $this->testoSemplice($utente->display_name) ?: $utente->user_login,
                'email' => $email,
            ]);

            // La password WordPress si porta solo finché l'utente non ne ha una nuova.
            if ($nuovo) {
                // Password di Laravel casuale: si entra con quella di WordPress.
                $user->forceFill(['password' => Str::random(40)]);
            }

            if ($nuovo || $user->legacy_password !== null) {
                $user->forceFill(['legacy_password' => $utente->user_pass]);
            }

            if ($admin) {
                $user->forceFill(['is_super_admin' => true]);
            }

            $user->save();
            $this->ricorda(0, $utente->ID, $user);

            $user->associations()->syncWithoutDetaching(
                collect($collegate)->mapWithKeys(fn (int $id) => [$id => ['role' => AssociationRole::Editor->value]])->all(),
            );

            $this->conta('account', $admin ? 'super admin' : 'editor');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Slug e link
    |--------------------------------------------------------------------------
    */

    /**
     * Calcola in anticipo i nuovi slug di articoli e pagine di un sito, così
     * i link interni si possono riscrivere anche verso contenuti importati dopo.
     */
    protected function pianificaSlug(int $blog): void
    {
        $sito = $this->siti[$blog];
        $this->paginaIniziale[$blog] = (int) $this->wp->opzione($blog, 'page_on_front');
        $usati = config('associations.reserved_content_slugs');
        $this->slug[$blog] = [];

        $pagine = $this->wp->contenuti($blog, 'page')->keyBy('ID');
        // Per i percorsi delle sottopagine servono anche i genitori non pubblicati.
        $genitori = $this->wp->contenuti($blog, 'page', ['publish', 'draft', 'private', 'pending'])->keyBy('ID');

        foreach (['post' => $this->wp->contenuti($blog, 'post'), 'page' => $pagine] as $tipo => $contenuti) {
            foreach ($contenuti as $c) {
                if ($tipo === 'page' && ((int) $c->ID === $this->paginaIniziale[$blog] || in_array($c->post_name, static::PAGINE_FISSE, true))) {
                    continue;
                }

                $vecchio = rawurldecode((string) $c->post_name);
                $base = preg_match('/^[a-z0-9][a-z0-9-]*$/', $vecchio) ? $vecchio : (Str::slug($vecchio ?: $c->post_title) ?: "contenuto-{$c->ID}");
                $nuovo = $this->slugLibero($base, fn (string $s): bool => in_array($s, $usati, true));
                $usati[] = $nuovo;

                $this->slug[$blog]["{$tipo}:{$c->ID}"] = $nuovo;

                // Le sottopagine su WordPress avevano il percorso del genitore.
                $percorso = $vecchio;
                $genitore = (int) $c->post_parent;

                while ($tipo === 'page' && $genitore && isset($genitori[$genitore])) {
                    $percorso = rawurldecode($genitori[$genitore]->post_name).'/'.$percorso;
                    $genitore = (int) $genitori[$genitore]->post_parent;
                }

                $this->slug[$blog][$percorso] = $nuovo;

                if ($percorso !== $nuovo && $percorso !== '') {
                    $this->aggiungiRedirect("/{$sito}/{$percorso}", "/{$sito}/{$nuovo}", $sito);
                }
            }
        }
    }

    protected function slugLibero(string $base, callable $occupato): string
    {
        $slug = $base;

        for ($n = 2; $occupato($slug); $n++) {
            $slug = "{$base}-{$n}";
        }

        return $slug;
    }

    protected function convertitore(int $blog, string $destinazione): Convertitore
    {
        return new Convertitore(
            immagine: function (int $id) use ($blog, $destinazione): ?string {
                $file = $this->media->allegato($blog, $id, $destinazione);

                return $file ? $this->media->pubblico($file) : null;
            },
            link: fn (string $url): string => $this->link($url, $destinazione),
        );
    }

    /**
     * Riscrive un link del vecchio sito: file di uploads => /storage/...,
     * pagine => nuovo percorso relativo. I link esterni restano com'erano.
     */
    protected function link(string $url, string $destinazione): string
    {
        $url = html_entity_decode(trim($url));
        $parti = parse_url($url);

        if ($parti === false || isset($parti['scheme']) && ! in_array(strtolower($parti['scheme']), ['http', 'https'], true)) {
            return $url;
        }

        $host = strtolower($parti['host'] ?? '');

        if ($host !== '' && ! in_array($host, config('migrazione.domini'), true)) {
            return $url;
        }

        if ($host === '' && ! str_starts_with($url, '/')) {
            return $url; // link relativo o ancora: si lascia
        }

        if (str_starts_with($url, '/storage/')) {
            return $url;
        }

        if ($file = $this->media->url($url, $destinazione)) {
            return $this->media->pubblico($file);
        }

        $percorso = trim(rawurldecode($parti['path'] ?? ''), '/');
        $frammento = isset($parti['fragment']) ? '#'.$parti['fragment'] : '';
        $segmenti = $percorso === '' ? [] : explode('/', $percorso);
        $primo = $segmenti[0] ?? '';
        $esclusi = config('migrazione.esclusi');

        if (isset($esclusi[$primo])) {
            return $esclusi[$primo];
        }

        $blog = array_search($primo, $this->siti, true);

        if ($blog === false) {
            return '/'.$percorso.$frammento; // pagina del portale
        }

        $resto = implode('/', array_slice($segmenti, 1));

        $nuovo = match (true) {
            $resto === '', in_array($resto, ['homepage', 'home'], true) => '',
            str_starts_with($resto, 'galleria/') => 'galleria',
            str_starts_with($resto, 'category/') => 'eventi',
            str_starts_with($resto, 'download/') => 'documenti',
            isset($this->slug[$blog][$resto]) => $this->slug[$blog][$resto],
            default => $resto,
        };

        return '/'.trim("{$primo}/{$nuovo}", '/').$frammento;
    }

    /*
    |--------------------------------------------------------------------------
    | Dati dell'associazione
    |--------------------------------------------------------------------------
    */

    /**
     * Recapiti dalla pagina "Contatti" (righe "Etichetta: valore").
     *
     * @return array<string, string|float>
     */
    protected function contatti(string $contenuto, Convertitore $convertitore): array
    {
        $testo = $convertitore->converti($contenuto);
        $html = $testo->html;
        $dati = [];

        // Coordinate dalla mappa di Google ("!2d<lng>!3d<lat>").
        if ($testo->mappa && preg_match('/!2d(-?\d+\.\d+)!3d(-?\d+\.\d+)/', $testo->mappa, $m)) {
            $dati['longitude'] = round((float) $m[1], 7);
            $dati['latitude'] = round((float) $m[2], 7);
        }

        $righe = preg_split('#<br\s*/?>|</p>|</h\d>|\n#i', $html);
        $senzaEtichetta = [];

        foreach ($righe as $riga) {
            $hrefs = preg_match_all('/href="([^"]+)"/', $riga, $h) ? $h[1] : [];
            $riga = trim(html_entity_decode(strip_tags($riga), ENT_QUOTES | ENT_HTML5), " \t\n\r\0\x0B\u{00A0}");

            if ($riga === '') {
                continue;
            }

            if (! preg_match('/^([^:]{2,40}):\s*(.*)$/u', $riga, $m)) {
                $senzaEtichetta[] = $riga;

                continue;
            }

            [$etichetta, $valore] = [mb_strtolower(trim($m[1])), trim($m[2])];

            if (str_contains($etichetta, 'sede') || str_contains($etichetta, 'indirizzo')) {
                $dati['address'] ??= $valore;
            } elseif (preg_match('/tel|cell|cel\.|whatsapp/', $etichetta) && preg_match_all('/\d/', $valore) >= 6) {
                $dati['phone'] ??= preg_replace('/\s*\(.*?\)\s*/', ' ', $valore);
            } elseif (preg_match('/e-?mail/', $etichetta) && preg_match('/[\w.+-]+@[\w-]+\.[\w.-]+/', $valore, $e)) {
                $dati['email'] ??= mb_strtolower($e[0]);
            } elseif (preg_match('/facebook/', $etichetta)) {
                $dati['facebook_url'] ??= $this->primoUrl($hrefs, 'facebook.com') ?? null;
            } elseif (preg_match('/sito|blog|web/', $etichetta)) {
                foreach ($hrefs as $href) {
                    if (str_contains($href, 'facebook.com')) {
                        $dati['facebook_url'] ??= $href;
                    } elseif (str_contains($href, 'instagram.com')) {
                        $dati['instagram_url'] ??= $href;
                    } elseif (filter_var($href, FILTER_VALIDATE_URL) && str_starts_with($href, 'http')) {
                        $dati['website'] ??= $href;
                    }
                }
            }
        }

        // Pagine senza etichette: email e social dai link, indirizzo dalla
        // prima riga che sembra una via.
        preg_match_all('/href="([^"]+)"/', $html, $h);
        $dati['email'] ??= ($m = $this->primoUrl($h[1], 'mailto:')) ? mb_strtolower(substr($m, 7)) : null;
        $dati['facebook_url'] ??= $this->primoUrl($h[1], 'facebook.com');
        $dati['instagram_url'] ??= $this->primoUrl($h[1], 'instagram.com');

        foreach ($senzaEtichetta as $riga) {
            if (! isset($dati['address']) && preg_match('/\b(via|viale|piazza|corso|largo|contrada|c\.da|vico)\b/i', $riga) && mb_strlen($riga) < 160) {
                $dati['address'] = $riga;
            }
        }

        if (isset($dati['email']) && ! filter_var($dati['email'], FILTER_VALIDATE_EMAIL)) {
            unset($dati['email']);
        }

        foreach (['address', 'phone'] as $campo) {
            if (isset($dati[$campo])) {
                $dati[$campo] = Str::limit(trim(preg_replace('/\s+/u', ' ', $dati[$campo]), ' -–'), 250, '');
            }
        }

        return array_filter($dati, fn ($v) => $v !== null && $v !== '');
    }

    protected function primoUrl(array $hrefs, string $contiene): ?string
    {
        foreach ($hrefs as $href) {
            if (str_contains($href, $contiene) && $href !== 'mailto:#') {
                return $href;
            }
        }

        return null;
    }

    protected function descrizioneBreve(?ContenutoConvertito $home, ?ContenutoConvertito $chiSiamo): ?string
    {
        foreach ([$chiSiamo, $home] as $fonte) {
            // Solo i paragrafi: i titoli ("Chi siamo", il nome) non servono.
            preg_match_all('#<p>(.*?)</p>#s', $fonte?->html ?? '', $m);
            $testo = (new ContenutoConvertito(implode("\n", array_map(fn ($p) => "<p>{$p}</p>", $m[1]))))->testo();

            if (mb_strlen($testo) >= 40) {
                return Str::limit(rtrim($testo, '. '), 280, '…');
            }
        }

        return null;
    }

    /**
     * Logo dalle opzioni del tema XTRA; in mancanza, l'immagine della
     * scheda nella pagina "Le associazioni" del portale.
     */
    protected function logo(int $blog, string $slug, string $destinazione): ?string
    {
        $tema = $this->wp->opzioneArray($blog, 'codevz_theme_options');
        $url = $tema['logo'] ?? $tema['logo_2'] ?? null;

        if (is_string($url) && $url !== '' && ($file = $this->media->url($url, $destinazione))) {
            return $file;
        }

        $elenco = $this->wp->contenuti(1, 'page')->firstWhere('post_name', 'le-associazioni');

        if ($elenco && preg_match('#\[cz_image[^\]]*image="(\d+)"[^\]]*link="url:[^"|]*%2F'.preg_quote($slug, '#').'%2F#', $elenco->post_content, $m)) {
            return $this->media->allegato(1, (int) $m[1], $destinazione);
        }

        return null;
    }

    /**
     * @return list<int>
     */
    protected function galleriaTema(array $meta): array
    {
        $tema = Sorgente::deserializza($meta['codevz_page_meta'] ?? null);
        $ids = is_array($tema) ? (string) ($tema['gallery'] ?? '') : '';

        return array_values(array_filter(array_map('intval', explode(',', $ids))));
    }

    /*
    |--------------------------------------------------------------------------
    | Utilità
    |--------------------------------------------------------------------------
    */

    /**
     * Crea o aggiorna il record collegato al contenuto WordPress.
     *
     * @param  class-string<Model>  $classe
     * @param  array<string, mixed>  $chiaveNaturale  per ritrovare un record importato prima del registro
     * @param  array<string, mixed>  $dati
     */
    protected function salva(int $blog, int $wpId, string $classe, array $chiaveNaturale, array $dati): Model
    {
        $modello = $this->trova($blog, $wpId, $classe)
            ?? $this->query($classe)->where($chiaveNaturale)->first()
            ?? new $classe;

        $modello->fill($dati)->save();
        $this->ricorda($blog, $wpId, $modello);

        return $modello;
    }

    protected function query(string $classe)
    {
        return method_exists($classe, 'withoutAssociationScope') ? $classe::withoutAssociationScope() : $classe::query();
    }

    /**
     * @param  class-string<Model>  $classe
     */
    protected function trova(int $blog, int $wpId, string $classe): ?Model
    {
        $id = DB::table('wordpress_imports')
            ->where(['blog_id' => $blog, 'wp_id' => $wpId, 'target_type' => $classe])
            ->value('target_id');

        return $id ? $this->query($classe)->find($id) : null;
    }

    protected function ricorda(int $blog, int $wpId, Model $modello): void
    {
        DB::table('wordpress_imports')->updateOrInsert(
            ['blog_id' => $blog, 'wp_id' => $wpId, 'target_type' => $modello::class],
            ['target_id' => $modello->getKey(), 'updated_at' => now(), 'created_at' => now()],
        );
    }

    protected function aggiungiRedirect(string $da, string $a, string $origine): void
    {
        $da = str_ends_with($da, '/*') ? '/'.trim(substr($da, 0, -2), '/').'/*' : Redirect::normalize($da);

        if ($da !== $a) {
            $this->redirect[$da] ??= [$a, $origine];
        }
    }

    protected function salvaRedirect(): void
    {
        foreach ($this->media->redirect as $da => $a) {
            $this->aggiungiRedirect($da, $a, 'file');
        }

        foreach (array_chunk($this->redirect, 200, true) as $blocco) {
            Redirect::query()->upsert(
                collect($blocco)->map(fn (array $r, string $da) => [
                    'from_path' => $da,
                    'to_path' => $r[0],
                    'status' => 301,
                    'source' => 'wordpress:'.$r[1],
                    'created_at' => now(),
                    'updated_at' => now(),
                ])->values()->all(),
                ['from_path'],
                ['to_path', 'status', 'source', 'updated_at'],
            );
        }
    }

    protected function scriviRapporto(bool $copia): void
    {
        $disco = Storage::disk('local');

        $csv = "da,a,origine\n";

        foreach (Redirect::query()->orderBy('from_path')->get() as $r) {
            $csv .= collect([$r->from_path, $r->to_path, $r->source])->map(fn ($v) => '"'.str_replace('"', '""', (string) $v).'"')->implode(',')."\n";
        }

        $disco->put('migrazione/redirect.csv', $csv);
        $disco->put('migrazione/file-necessari.txt', implode("\n", array_keys($this->media->necessari))."\n");

        $account = $this->conteggi['account'] ?? [];
        unset($this->conteggi['account']);

        $righe = collect($this->conteggi)->map(fn (array $c, string $sito) => [
            $sito, $c['articoli'] ?? 0, $c['pagine'] ?? 0, $c['gallerie'] ?? 0, $c['documenti'] ?? 0,
        ])->values();

        $this->newLine();
        $this->table(['Sito', 'Articoli', 'Pagine', 'Gallerie', 'Documenti'], $righe->all());

        $mancanti = array_keys($this->media->mancanti);

        $md = "# Rapporto migrazione WordPress\n\n".now()->toDateTimeString()."\n\n"
            ."| Sito | Articoli | Pagine | Gallerie | Documenti |\n|---|---|---|---|---|\n"
            .$righe->map(fn ($r) => '| '.implode(' | ', $r).' |')->implode("\n")."\n\n"
            .'File usati: '.count($this->media->necessari).($copia ? ', copiati in questo giro: '.$this->media->copiati : ' (non copiati: --senza-file)')."\n"
            .'Redirect: '.Redirect::query()->count()."\n"
            .'Account: '.($account['super admin'] ?? 0).' super admin, '.($account['editor'] ?? 0)." editor\n\n"
            ."## Da controllare\n\n".(collect($this->avvisi)->unique()->map(fn ($a) => "- {$a}")->implode("\n") ?: '- Niente.')."\n"
            .($mancanti ? "\n## File non trovati in uploads\n\n".collect($mancanti)->map(fn ($f) => "- {$f}")->implode("\n")."\n" : '');

        $disco->put('migrazione/rapporto.md', $md);

        $this->components->info('Rapporto in '.$disco->path('migrazione/rapporto.md').', redirect in '.$disco->path('migrazione/redirect.csv'));

        if ($mancanti) {
            $this->components->warn(count($mancanti).' file non trovati in uploads: elenco nel rapporto.');
        }
    }

    protected function conta(string $sito, string $cosa): void
    {
        $this->conteggi[$sito][$cosa] = ($this->conteggi[$sito][$cosa] ?? 0) + 1;
    }

    protected function testoSemplice(?string $testo): string
    {
        return trim(html_entity_decode(strip_tags((string) $testo), ENT_QUOTES | ENT_HTML5));
    }

    protected function data(?string $valore): ?CarbonImmutable
    {
        if (! $valore || str_starts_with($valore, '0000')) {
            return null;
        }

        return CarbonImmutable::parse($valore, config('app.timezone'));
    }

    /**
     * "Festa del Volontariato 21 novembre 2021" => 2021-11-21.
     * Senza una data completa nel titolo, la data dell'evento resta vuota
     * e il sito usa quella di pubblicazione.
     */
    protected function dataNelTitolo(string $titolo): ?CarbonImmutable
    {
        if (! preg_match('/\b(\d{1,2})\s+('.implode('|', array_keys(static::MESI)).')\s+(\d{4})\b/iu', $titolo, $m)) {
            return null;
        }

        $mese = static::MESI[mb_strtolower($m[2])];

        return checkdate($mese, (int) $m[1], (int) $m[3])
            ? CarbonImmutable::create((int) $m[3], $mese, (int) $m[1], 0, 0, 0, config('app.timezone'))
            : null;
    }
}
