<?php

namespace App\Support;

use App\Models\PortalSetting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Testi e recapiti del portale modificabili dal pannello del CAV
 * (Admin → Testi del portale).
 *
 * Ogni testo ha un valore predefinito, scritto qui o in config/portale.php;
 * il pannello salva in portal_settings solo i testi cambiati. Se un testo
 * modificato viene svuotato torna il predefinito.
 *
 * Nei testi si possono usare:
 * - segnaposto tra graffe: {cav}, {csv}, {nome}, {luogo} e, dove indicato,
 *   {associazioni} ("23 associazioni");
 * - nei campi "con formattazione": *parola* per evidenziare e
 *   [testo del link](/indirizzo) per un link.
 */
class TestiPortale
{
    protected const CACHE_KEY = 'portale.testi';

    /** Cartella del disco public per le immagini caricate dal pannello. */
    public const CARTELLA_IMMAGINI = 'portale/logo';

    /**
     * Sezioni e campi del pannello, nell'ordine in cui compaiono.
     *
     * Tipi: testo, testo-lungo, ricco (testo-lungo con *evidenza* e [link](url)),
     * righe (una voce per riga), email, url, immagine (percorso sul disco
     * public), si-no ('1' o '0').
     * Un campo senza 'predefinito' prende il valore da config('portale.<chiave>').
     *
     * @return array<string, array{titolo: string, descrizione?: string, campi: array<string, array{etichetta: string, tipo?: string, predefinito?: string, aiuto?: string}>}>
     */
    public static function sezioni(): array
    {
        $iscrizione = route('moduli.iscrizione-associazione', absolute: false);
        $associazioni = route('associazioni', absolute: false);

        return [
            'generale' => [
                'titolo' => 'Generale',
                'descrizione' => 'Nome del sito, voci del menu e piè di pagina.',
                'campi' => [
                    'nome' => ['etichetta' => 'Nome del sito', 'aiuto' => 'Compare nell\'intestazione, nel piè di pagina e nei mini siti. Segnaposto: {nome}.'],
                    'luogo' => ['etichetta' => 'Città', 'aiuto' => 'Sotto il nome del sito. Segnaposto: {luogo}.'],
                    'menu.progetto' => ['etichetta' => 'Menu: voce "Progetto"', 'predefinito' => 'Progetto'],
                    'menu.associazioni' => ['etichetta' => 'Menu: voce "Associazioni"', 'predefinito' => 'Associazioni'],
                    'menu.eventi' => ['etichetta' => 'Menu: voce "Eventi"', 'predefinito' => 'Eventi'],
                    'menu.contatti' => ['etichetta' => 'Menu: voce "Contatti"', 'predefinito' => 'Contatti'],
                    'menu.pulsante' => ['etichetta' => 'Menu: pulsante', 'predefinito' => 'Diventa volontario', 'aiuto' => 'Usato anche nel piè di pagina.'],
                    'piede.descrizione' => ['etichetta' => 'Piè di pagina: presentazione', 'tipo' => 'testo-lungo', 'predefinito' => 'Un progetto del Coordinamento Associazioni di Volontariato di Martina Franca con il sostegno del {csv}.'],
                    'piede.sito' => ['etichetta' => 'Piè di pagina: titolo dei link', 'predefinito' => 'Il sito'],
                    'piede.sostegno' => ['etichetta' => 'Piè di pagina: titolo dei sostenitori', 'predefinito' => 'Con il sostegno di'],
                    'sostenitori' => ['etichetta' => 'Sostenitori', 'tipo' => 'righe', 'aiuto' => 'Uno per riga.'],
                    'piede.area_riservata' => ['etichetta' => 'Piè di pagina: link al pannello', 'predefinito' => 'Area riservata'],
                ],
            ],

            'logo' => [
                'titolo' => 'Logo',
                'descrizione' => 'Il logo del sito principale, nell\'intestazione e nel piè di pagina. Senza un logo caricato si usa il marchio attuale (tre persone sotto un arco).',
                'campi' => [
                    'logo' => ['etichetta' => 'Logo', 'tipo' => 'immagine', 'predefinito' => '', 'aiuto' => 'SVG o PNG con fondo trasparente, al massimo 2 MB. Viene mostrato alto circa 40 pixel.'],
                    'logo_scuro' => ['etichetta' => 'Logo per il piè di pagina (fondo scuro)', 'tipo' => 'immagine', 'predefinito' => '', 'aiuto' => 'Facoltativo: una versione chiara del logo. Se manca si usa il logo qui sopra.'],
                    'logo_nome' => ['etichetta' => 'Mostra il nome del sito accanto al logo', 'tipo' => 'si-no', 'predefinito' => '1', 'aiuto' => 'Spegnilo se il logo contiene già il nome.'],
                ],
            ],

            'home' => [
                'titolo' => 'Home',
                'campi' => [
                    'home.titolo' => ['etichetta' => 'Titolo', 'predefinito' => 'Il volontariato a Martina Franca'],
                    'home.introduzione' => ['etichetta' => 'Sotto il titolo', 'tipo' => 'testo-lungo', 'predefinito' => '{associazioni} in rete: chi sono, cosa organizzano e come dare una mano, anche solo per qualche ora.', 'aiuto' => '{associazioni} diventa il numero delle associazioni pubblicate, per esempio "23 associazioni".'],
                    'home.pulsante_volontario' => ['etichetta' => 'Pulsante principale', 'predefinito' => 'Diventa volontario'],
                    'home.pulsante_associazioni' => ['etichetta' => 'Pulsante secondario', 'predefinito' => 'Trova un\'associazione'],
                    'home.eventi' => ['etichetta' => 'Eventi: titolo', 'predefinito' => 'Prossimi eventi'],
                    'home.eventi_senza' => ['etichetta' => 'Eventi: titolo se non ce ne sono in programma', 'predefinito' => 'Dalla rete', 'aiuto' => 'In quel caso la home mostra le ultime notizie.'],
                    'home.eventi_link' => ['etichetta' => 'Eventi: link all\'archivio', 'predefinito' => 'Tutti gli eventi'],
                    'home.eventi_vuoto' => ['etichetta' => 'Eventi: messaggio se non c\'è nulla', 'predefinito' => 'Al momento non ci sono eventi in programma.'],
                    'home.progetto_etichetta' => ['etichetta' => 'Progetto: etichetta', 'predefinito' => 'Il progetto'],
                    'home.progetto_frase' => ['etichetta' => 'Progetto: frase', 'tipo' => 'ricco', 'predefinito' => 'Dal 2018 le associazioni del Coordinamento hanno un sito *comune*: ognuna racconta cosa fa, e chi vuole dare una mano sa a chi rivolgersi.', 'aiuto' => 'La frase si accende scorrendo la pagina. Metti tra asterischi una sola parola da evidenziare in rosso, per esempio *comune*.'],
                    'home.progetto_link' => ['etichetta' => 'Progetto: link', 'predefinito' => 'Come è nato il progetto'],
                    'home.associazioni' => ['etichetta' => 'Associazioni: titolo', 'predefinito' => 'Le associazioni'],
                    'home.associazioni_testo' => ['etichetta' => 'Associazioni: testo', 'tipo' => 'testo-lungo', 'predefinito' => 'Ognuna ha il suo spazio sul sito: chi è, cosa fa, i suoi eventi e i documenti.'],
                    'home.associazioni_tutte' => ['etichetta' => 'Associazioni: pulsante per vederle tutte', 'predefinito' => 'Vedi tutte le {associazioni}', 'aiuto' => 'Compare solo se le associazioni sono più di 12.'],
                    'home.associazioni_manca' => ['etichetta' => 'Associazioni: invito a iscriversi', 'tipo' => 'ricco', 'predefinito' => "La tua associazione non c'è? [Iscrivila alla rete]({$iscrizione})"],
                    'home.volontario' => ['etichetta' => 'Volontari: titolo', 'predefinito' => 'Offri qualche ora a un\'associazione'],
                    'home.volontario_testo' => ['etichetta' => 'Volontari: testo accanto al modulo', 'tipo' => 'testo-lungo', 'predefinito' => 'Lascia nome e recapiti e, se vuoi, scegli l\'associazione: ti ricontatta lei. Se non sai quale, ti aiuta il {cav}.'],
                ],
            ],

            'progetto' => [
                'titolo' => 'Il progetto',
                'descrizione' => 'Il testo della pagina si modifica in "Pagine del portale".',
                'campi' => [
                    'progetto.etichetta' => ['etichetta' => 'Etichetta sopra il titolo', 'predefinito' => 'Il progetto', 'aiuto' => 'È anche il titolo della scheda del browser.'],
                    'progetto.titolo' => ['etichetta' => 'Titolo', 'predefinito' => 'Un sito comune per le associazioni di Martina Franca'],
                    'progetto.descrizione' => ['etichetta' => 'Descrizione per i motori di ricerca', 'tipo' => 'testo-lungo', 'predefinito' => 'Perché è nato il sito comune delle associazioni di volontariato di Martina Franca.'],
                    'progetto.riquadro' => ['etichetta' => 'Riquadro laterale', 'predefinito' => 'Oggi la rete conta {associazioni}.'],
                    'progetto.pulsante_volontario' => ['etichetta' => 'Pulsante principale', 'predefinito' => 'Diventa volontario'],
                    'progetto.pulsante_associazioni' => ['etichetta' => 'Pulsante secondario', 'predefinito' => 'Conosci le associazioni'],
                ],
            ],

            'associazioni' => [
                'titolo' => 'Associazioni',
                'campi' => [
                    'associazioni.titolo' => ['etichetta' => 'Titolo', 'predefinito' => 'Le associazioni', 'aiuto' => 'Usato anche nel piè di pagina.'],
                    'associazioni.introduzione' => ['etichetta' => 'Introduzione', 'tipo' => 'testo-lungo', 'predefinito' => '{associazioni} con un proprio spazio sul sito. Scegli un ambito per restringere l\'elenco.'],
                    'associazioni.descrizione' => ['etichetta' => 'Descrizione per i motori di ricerca', 'tipo' => 'testo-lungo', 'predefinito' => 'Le associazioni di volontariato della rete di Martina Franca, divise per ambito.'],
                    'associazioni.vuoto' => ['etichetta' => 'Messaggio se un ambito è vuoto', 'tipo' => 'ricco', 'predefinito' => "Nessuna associazione in questo ambito, per ora. [Vedi tutte]({$associazioni})."],
                    'associazioni.invito' => ['etichetta' => 'Invito in fondo alla pagina', 'predefinito' => 'La tua associazione opera a Martina Franca e non è in elenco?'],
                    'associazioni.invito_pulsante' => ['etichetta' => 'Pulsante dell\'invito', 'predefinito' => 'Iscrivi la tua associazione', 'aiuto' => 'Usato anche nel piè di pagina.'],
                ],
            ],

            'eventi' => [
                'titolo' => 'Eventi',
                'campi' => [
                    'eventi.titolo' => ['etichetta' => 'Titolo', 'predefinito' => 'Eventi della rete', 'aiuto' => 'Usato anche nel piè di pagina.'],
                    'eventi.introduzione' => ['etichetta' => 'Introduzione', 'tipo' => 'testo-lungo', 'predefinito' => 'Incontri, raccolte e giornate in piazza organizzati dalle associazioni, con le notizie più recenti.'],
                    'eventi.descrizione' => ['etichetta' => 'Descrizione per i motori di ricerca', 'tipo' => 'testo-lungo', 'predefinito' => 'Gli eventi e le notizie di tutte le associazioni di volontariato di Martina Franca.'],
                    'eventi.in_programma' => ['etichetta' => 'Titolo degli eventi in programma', 'predefinito' => 'In programma'],
                    'eventi.archivio' => ['etichetta' => 'Titolo dell\'archivio', 'predefinito' => 'Già passati e notizie'],
                    'eventi.archivio_solo' => ['etichetta' => 'Titolo dell\'archivio se non ci sono eventi in programma', 'predefinito' => 'Notizie ed eventi passati'],
                    'eventi.vuoto' => ['etichetta' => 'Messaggio se non c\'è nulla', 'predefinito' => 'Ancora nessuna notizia pubblicata.'],
                ],
            ],

            'moduli' => [
                'titolo' => 'Moduli',
                'descrizione' => 'Le pagine Diventa volontario, Iscrivi la tua associazione e Contatti.',
                'campi' => [
                    'volontario.titolo' => ['etichetta' => 'Diventa volontario: titolo', 'predefinito' => 'Diventa volontario'],
                    'volontario.introduzione' => ['etichetta' => 'Diventa volontario: introduzione', 'tipo' => 'testo-lungo', 'predefinito' => 'Lascia i tuoi recapiti e, se vuoi, scegli l\'associazione che ti interessa: ti ricontatta lei o il {cav}.'],
                    'volontario.aiuto' => ['etichetta' => 'Diventa volontario: consiglio', 'tipo' => 'ricco', 'predefinito' => "Non sai da dove cominciare? [Guarda le associazioni]({$associazioni}) o lascia la scelta a noi."],
                    'volontario.descrizione' => ['etichetta' => 'Diventa volontario: descrizione per i motori di ricerca', 'tipo' => 'testo-lungo', 'predefinito' => 'Lascia i tuoi recapiti e scegli un\'associazione: ti ricontatteranno per conoscerti.'],
                    'iscrizione.titolo' => ['etichetta' => 'Iscrivi la tua associazione: titolo', 'predefinito' => 'Iscrivi la tua associazione'],
                    'iscrizione.introduzione' => ['etichetta' => 'Iscrivi la tua associazione: introduzione', 'tipo' => 'testo-lungo', 'predefinito' => 'La tua associazione opera a Martina Franca e vuole far parte della rete? Compila il modulo: il {cav} ti ricontatterà per attivare il vostro spazio sul sito.'],
                    'contatti.titolo' => ['etichetta' => 'Contatti: titolo', 'predefinito' => 'Contatti'],
                    'contatti.introduzione' => ['etichetta' => 'Contatti: introduzione', 'tipo' => 'testo-lungo', 'predefinito' => 'Per informazioni sulla rete, sul sito o sul volontariato in città scrivi al {cav}.'],
                    'contatti.csv' => ['etichetta' => 'Contatti: riga sul CSV', 'predefinito' => '{csv_descrizione}, sostiene il progetto.'],
                    'contatti.csv_link' => ['etichetta' => 'Contatti: link al sito del CSV', 'predefinito' => 'Sito del CSV'],
                ],
            ],

            'privacy' => [
                'titolo' => 'Privacy',
                'descrizione' => 'Il testo dell\'informativa si modifica in "Pagine del portale".',
                'campi' => [
                    'privacy.titolo' => ['etichetta' => 'Titolo', 'predefinito' => 'Informativa sulla privacy'],
                    'privacy.link' => ['etichetta' => 'Link nel piè di pagina', 'predefinito' => 'Privacy', 'aiuto' => 'È anche il titolo della scheda del browser.'],
                ],
            ],

            'recapiti' => [
                'titolo' => 'Recapiti',
                'descrizione' => 'Recapiti del CAV e del CSV, nel piè di pagina e nella pagina Contatti. I recapiti vuoti non vengono mostrati.',
                'campi' => [
                    'cav.nome' => ['etichetta' => 'CAV: nome', 'aiuto' => 'Segnaposto: {cav}.'],
                    'cav.descrizione' => ['etichetta' => 'CAV: nome per esteso'],
                    'cav.sede' => ['etichetta' => 'CAV: sede'],
                    'cav.indirizzo' => ['etichetta' => 'CAV: indirizzo'],
                    'cav.telefono' => ['etichetta' => 'CAV: telefono'],
                    'cav.email' => ['etichetta' => 'CAV: email', 'tipo' => 'email', 'aiuto' => 'Riceve anche una copia di tutte le richieste inviate con i moduli del sito.'],
                    'cav.facebook' => ['etichetta' => 'CAV: pagina Facebook', 'tipo' => 'url'],
                    'csv.nome' => ['etichetta' => 'CSV: nome', 'aiuto' => 'Segnaposto: {csv}.'],
                    'csv.descrizione' => ['etichetta' => 'CSV: nome per esteso', 'aiuto' => 'Segnaposto: {csv_descrizione}.'],
                    'csv.sito' => ['etichetta' => 'CSV: sito', 'tipo' => 'url'],
                ],
            ],

            'seo' => [
                'titolo' => 'SEO e social',
                'descrizione' => 'Come il sito compare su Google e quando un link viene condiviso su WhatsApp o Facebook. Valgono per tutto il sito quando una pagina, un articolo o un mini sito non ha valori suoi (si impostano nella sezione "SEO e condivisione" di ogni contenuto).',
                'campi' => [
                    'seo.titolo' => ['etichetta' => 'Titolo della home', 'predefinito' => '{nome} · Associazioni di volontariato a {luogo}', 'aiuto' => 'Il titolo blu nei risultati di Google. Meglio tra 50 e 60 caratteri, con le parole che le persone cercano.'],
                    'seo.descrizione' => ['etichetta' => 'Descrizione del sito', 'tipo' => 'testo-lungo', 'predefinito' => 'Le associazioni di volontariato di Martina Franca, i loro eventi e come dare una mano: scegli un\'associazione e diventa volontario.', 'aiuto' => 'Il testo sotto il titolo nei risultati di Google, usato dove una pagina non ne ha uno suo. Meglio tra 120 e 160 caratteri.'],
                    'seo.parole_chiave' => ['etichetta' => 'Parole chiave', 'tipo' => 'testo-lungo', 'predefinito' => 'volontariato, Martina Franca, associazioni di volontariato, diventare volontario, eventi solidali, terzo settore, CAV Martina Franca', 'aiuto' => 'Separate da virgole. Si aggiungono a quelle di ogni pagina. Google dà poco peso a questo campo: conta di più usare le stesse parole nei titoli e nei testi.'],
                    'seo.immagine' => ['etichetta' => 'Immagine per le condivisioni', 'tipo' => 'immagine', 'predefinito' => '', 'aiuto' => 'Compare quando un link al sito viene condiviso, se la pagina non ha un\'immagine sua. 1200 × 630 pixel, JPG o PNG.'],
                    'seo.twitter' => ['etichetta' => 'Profilo X (Twitter)', 'predefinito' => '', 'aiuto' => 'Facoltativo, per esempio @cavmartina.'],
                    'seo.indicizza' => ['etichetta' => 'Fai trovare il sito ai motori di ricerca', 'tipo' => 'si-no', 'predefinito' => '1', 'aiuto' => 'Spegnilo solo su una copia di prova del sito: tutte le pagine verranno escluse da Google.'],
                    'seo.google' => ['etichetta' => 'Verifica Google Search Console', 'predefinito' => '', 'aiuto' => 'Solo il codice del meta tag "google-site-verification" (il valore di content). Serve per vedere in Search Console come va il sito su Google.'],
                    'seo.bing' => ['etichetta' => 'Verifica Bing Webmaster Tools', 'predefinito' => '', 'aiuto' => 'Solo il codice del meta tag "msvalidate.01".'],
                ],
            ],
        ];
    }

    /**
     * Tutti i campi, per chiave.
     *
     * @return array<string, array{etichetta: string, tipo?: string, predefinito?: string, aiuto?: string}>
     */
    public static function campi(): array
    {
        return collect(static::sezioni())->flatMap(fn (array $sezione): array => $sezione['campi'])->all();
    }

    public static function predefinito(string $chiave): string
    {
        $campo = static::campi()[$chiave] ?? null;

        if ($campo !== null && array_key_exists('predefinito', $campo)) {
            return $campo['predefinito'];
        }

        $valore = config('portale.'.$chiave);

        return is_array($valore) ? implode("\n", $valore) : (string) $valore;
    }

    /**
     * Valore attuale, senza segnaposto sostituiti.
     */
    public static function grezzo(string $chiave): string
    {
        $salvato = static::salvati()[$chiave] ?? null;

        return filled($salvato) ? $salvato : static::predefinito($chiave);
    }

    /**
     * Testo semplice, con i segnaposto sostituiti (da stampare con {{ }}).
     *
     * @param  array<string, string|int>  $segnaposto
     */
    public static function testo(string $chiave, array $segnaposto = []): string
    {
        return static::sostituisci(static::grezzo($chiave), $segnaposto);
    }

    /**
     * Testo con *evidenza* e [link](url), già protetto per l'HTML.
     * Con $forte = true l'evidenza diventa <span data-forte> (la frase della home).
     *
     * @param  array<string, string|int>  $segnaposto
     */
    public static function html(string $chiave, array $segnaposto = [], bool $forte = false): HtmlString
    {
        $html = e(static::testo($chiave, $segnaposto));

        $html = preg_replace_callback('/\[([^\]\n]+)\]\(([^)\s]+)\)/u', function (array $m): string {
            $url = html_entity_decode($m[2], ENT_QUOTES);

            if (! preg_match('#^(https?://|mailto:|tel:|/|\#)#i', $url)) {
                return $m[1];
            }

            $esterno = Str::startsWith($url, ['http://', 'https://']) && ! Str::startsWith($url, url('/'));

            return '<a href="'.e($url).'" class="link"'.($esterno ? ' rel="noopener"' : '').'>'.$m[1].'</a>';
        }, $html);

        $html = preg_replace(
            '/\*([^*\n]+)\*/u',
            $forte ? '<span data-forte>$1</span>' : '<strong>$1</strong>',
            $html,
        );

        return new HtmlString($html);
    }

    /**
     * Elenco di voci, una per riga (es. i sostenitori).
     *
     * @return list<string>
     */
    public static function righe(string $chiave): array
    {
        return collect(preg_split('/\R/u', static::testo($chiave)))
            ->map(fn (string $riga): string => trim($riga))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Salva i valori del pannello: quelli vuoti o uguali al predefinito
     * vengono tolti, così seguono eventuali cambi dei predefiniti.
     *
     * @param  array<string, string|null>  $valori  per chiave
     */
    public static function salva(array $valori): void
    {
        foreach (array_keys(static::campi()) as $chiave) {
            if (! array_key_exists($chiave, $valori)) {
                continue;
            }

            $tipo = static::campi()[$chiave]['tipo'] ?? 'testo';
            $valore = static::normalizza($valori[$chiave], $tipo);

            if ($tipo === 'immagine') {
                static::eliminaImmagineSostituita($chiave, $valore);
            }

            if (($valore === '' && $tipo !== 'si-no') || $valore === static::normalizza(static::predefinito($chiave), $tipo)) {
                PortalSetting::query()->whereKey($chiave)->delete();
            } else {
                PortalSetting::query()->updateOrCreate(['key' => $chiave], ['value' => $valore]);
            }
        }

        static::dimentica();
    }

    public static function dimentica(): void
    {
        Cache::forget(self::CACHE_KEY);
        app()->forgetInstance(self::CACHE_KEY);
    }

    /**
     * @return array<string, string>
     */
    protected static function salvati(): array
    {
        // Una lettura della cache per richiesta: il valore resta nel container.
        if (! app()->bound(self::CACHE_KEY)) {
            app()->instance(self::CACHE_KEY, Cache::rememberForever(
                self::CACHE_KEY,
                fn (): array => PortalSetting::query()->pluck('value', 'key')->all(),
            ));
        }

        return app(self::CACHE_KEY);
    }

    /**
     * @param  array<string, string|int>  $segnaposto
     */
    protected static function sostituisci(string $testo, array $segnaposto): string
    {
        if (! str_contains($testo, '{')) {
            return $testo;
        }

        $globali = [
            'nome' => fn () => static::grezzo('nome'),
            'luogo' => fn () => static::grezzo('luogo'),
            'cav' => fn () => static::grezzo('cav.nome'),
            'csv' => fn () => static::grezzo('csv.nome'),
            'csv_descrizione' => fn () => static::grezzo('csv.descrizione'),
        ];

        return preg_replace_callback('/\{([a-z_]+)\}/', function (array $m) use ($segnaposto, $globali): string {
            if (array_key_exists($m[1], $segnaposto)) {
                return (string) $segnaposto[$m[1]];
            }

            return isset($globali[$m[1]]) ? $globali[$m[1]]() : $m[0];
        }, $testo);
    }

    protected static function normalizza(mixed $valore, string $tipo = 'testo'): string
    {
        if ($tipo === 'si-no') {
            return filter_var($valore, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
        }

        // Il caricamento di Filament può restituire un elenco di un solo file.
        if (is_array($valore)) {
            $valore = Arr::first($valore);
        }

        return trim(str_replace("\r\n", "\n", (string) $valore));
    }

    /**
     * Toglie dal disco il logo precedente quando viene sostituito o rimosso.
     */
    protected static function eliminaImmagineSostituita(string $chiave, string $nuovo): void
    {
        $vecchio = static::salvati()[$chiave] ?? null;

        if (filled($vecchio) && $vecchio !== $nuovo && str_starts_with($vecchio, self::CARTELLA_IMMAGINI.'/')) {
            Storage::disk('public')->delete($vecchio);
        }
    }

    /**
     * Indirizzo pubblico del logo caricato, o null per usare il marchio.
     * Per il fondo scuro si preferisce la versione chiara, se c'è.
     */
    public static function logo(bool $scuro = false): ?string
    {
        $percorso = $scuro && filled(static::grezzo('logo_scuro')) ? static::grezzo('logo_scuro') : static::grezzo('logo');

        return filled($percorso) ? Storage::disk('public')->url($percorso) : null;
    }

    public static function attivo(string $chiave): bool
    {
        return static::grezzo($chiave) === '1';
    }

    /**
     * "1 associazione", "23 associazioni": per il segnaposto {associazioni}.
     */
    public static function associazioni(int $numero): string
    {
        return $numero.' '.($numero === 1 ? 'associazione' : 'associazioni');
    }
}
