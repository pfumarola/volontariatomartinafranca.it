<?php

namespace App\Support\Wordpress;

use Closure;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

/**
 * Trasforma il contenuto di un post WordPress (editor classico, WPBakery,
 * Divi, shortcode del tema XTRA) in HTML semplice per il nuovo editor.
 *
 * - gli shortcode di impaginazione spariscono e resta il testo;
 * - immagini, pulsanti, titoli e gallerie diventano HTML normale;
 * - stili, classi e attributi del vecchio tema vengono tolti;
 * - i link vengono riscritti con la funzione passata al costruttore.
 *
 * Le immagini sono indicate da WordPress con l'id dell'allegato: le risolve
 * la funzione $immagine (id => URL nuovo o null).
 */
class Convertitore
{
    /** Shortcode riconosciuti: tutti gli altri "[...]" restano testo. */
    protected const SHORTCODE = '/^(?:vc|et_pb|cz|rev|su|wpb|vcex|ult)_[a-z0-9_]*$|^(?:gallery|caption|embed|video|audio|playlist|contact-form-7|download-attachments|rev_slider|vc_row)$/';

    /** Elementi di blocco: non vanno racchiusi in un paragrafo. */
    protected const BLOCCHI = 'table|thead|tfoot|caption|col|colgroup|tbody|tr|td|th|div|dl|dd|dt|ul|ol|li|pre|form|map|area|blockquote|address|math|style|p|h[1-6]|hr|fieldset|legend|section|article|aside|hgroup|header|footer|nav|figure|figcaption|details|menu|summary|iframe';

    /** @var list<int> */
    protected array $galleria = [];

    protected ?string $mappa = null;

    /**
     * @param  Closure(int): ?string  $immagine  id allegato => URL dell'immagine importata
     * @param  Closure(string): string  $link  URL vecchio => URL nuovo
     */
    public function __construct(
        protected Closure $immagine,
        protected Closure $link,
    ) {}

    /**
     * @param  bool  $galleriaInline  true per le pagine (niente campo galleria):
     *                                le immagini delle gallerie restano nel testo.
     */
    public function converti(?string $contenuto, bool $galleriaInline = false): ContenutoConvertito
    {
        $this->galleria = [];
        $this->mappa = null;

        $contenuto = (string) $contenuto;
        $contenuto = preg_replace('/<!--.*?-->/s', '', $contenuto);
        $html = $this->renderNodi($this->analizza($contenuto), $galleriaInline);
        $html = $this->pulisci($html);

        return new ContenutoConvertito(
            html: $html,
            galleria: array_values(array_unique($this->galleria)),
            mappa: $this->mappa,
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Shortcode
    |--------------------------------------------------------------------------
    */

    /**
     * Albero di nodi: stringhe (testo) e array ['nome', 'attr', 'figli'];
     * 'figli' è null per gli shortcode senza chiusura.
     *
     * @return list<string|array{nome: string, attr: array<string, string>, figli: list<mixed>|null}>
     */
    protected function analizza(string $testo): array
    {
        preg_match_all('/\[(\/?)([a-z][a-z0-9_-]*)((?:[^\[\]"\']|"[^"]*"|\'[^\']*\')*?)(\/?)\]/i', $testo, $tag, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);

        // Sequenza di token: testo e tag riconosciuti.
        $token = [];
        $pos = 0;

        foreach ($tag as $t) {
            $nome = strtolower($t[2][0]);

            if (! preg_match(static::SHORTCODE, $nome)) {
                continue;
            }

            if ($t[0][1] > $pos) {
                $token[] = substr($testo, $pos, $t[0][1] - $pos);
            }

            $token[] = [
                'nome' => $nome,
                'chiusura' => $t[1][0] === '/',
                'autochiuso' => $t[4][0] === '/',
                'attr' => $this->attributi($t[3][0]),
            ];
            $pos = $t[0][1] + strlen($t[0][0]);
        }

        if ($pos < strlen($testo)) {
            $token[] = substr($testo, $pos);
        }

        $i = 0;

        return $this->nodi($token, $i, null);
    }

    /**
     * @param  list<string|array<string, mixed>>  $token
     * @return list<mixed>
     */
    protected function nodi(array $token, int &$i, ?string $fine): array
    {
        $nodi = [];

        while ($i < count($token)) {
            $t = $token[$i++];

            if (is_string($t)) {
                $nodi[] = $t;

                continue;
            }

            if ($t['chiusura']) {
                if ($t['nome'] === $fine) {
                    return $nodi;
                }

                continue; // chiusura orfana
            }

            $nodo = ['nome' => $t['nome'], 'attr' => $t['attr'], 'figli' => null];

            if (! $t['autochiuso'] && $this->haChiusura($token, $i, $t['nome'])) {
                $nodo['figli'] = $this->nodi($token, $i, $t['nome']);
            }

            $nodi[] = $nodo;
        }

        return $nodi;
    }

    /** C'è un [/nome] più avanti, allo stesso livello? */
    protected function haChiusura(array $token, int $da, string $nome): bool
    {
        $livello = 0;

        for ($j = $da; $j < count($token); $j++) {
            $t = $token[$j];

            if (is_string($t) || $t['nome'] !== $nome) {
                continue;
            }

            if (! $t['chiusura']) {
                $livello += $t['autochiuso'] ? 0 : 1;
            } elseif ($livello-- === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, string>
     */
    protected function attributi(string $testo): array
    {
        $attr = [];

        preg_match_all('/([a-z0-9_-]+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|(\S+))/i', $testo, $m, PREG_SET_ORDER);

        foreach ($m as $a) {
            $attr[strtolower($a[1])] = html_entity_decode($a[2] !== '' ? $a[2] : (($a[3] ?? '') !== '' ? $a[3] : ($a[4] ?? '')), ENT_QUOTES | ENT_HTML5);
        }

        return $attr;
    }

    protected function renderNodi(array $nodi, bool $galleriaInline): string
    {
        $out = '';

        foreach ($nodi as $nodo) {
            $out .= is_string($nodo) ? $nodo : $this->renderShortcode($nodo, $galleriaInline);
        }

        return $out;
    }

    protected function renderShortcode(array $nodo, bool $galleriaInline): string
    {
        $a = $nodo['attr'];
        $interno = fn (): string => $this->renderNodi($nodo['figli'] ?? [], $galleriaInline);

        switch ($nodo['nome']) {
            case 'vc_custom_heading':
            case 'cz_title':
                $testo = trim($a['text'] ?? '');

                if ($testo === '' || ($a['source'] ?? '') === 'post_title') {
                    return $nodo['nome'] === 'cz_title' ? "\n\n".$interno()."\n\n" : '';
                }

                preg_match('/tag:(h[1-6]|p|div)/', $a['font_container'] ?? '', $m);
                $h = in_array($m[1] ?? 'h2', ['h1', 'h2'], true) ? 'h2' : ($m[1] ?? 'h2');
                $h = in_array($h, ['p', 'div'], true) ? 'h3' : $h;
                $testo = e($testo);
                $url = $this->urlVc($a['link'] ?? '');

                return "\n\n<{$h}>".($url ? '<a href="'.e($url).'">'.$testo.'</a>' : $testo)."</{$h}>\n\n";

            case 'vc_text_separator':
                $titolo = trim($a['title'] ?? '', " `\"'");

                return $titolo !== '' ? "\n\n<h3>".e($titolo)."</h3>\n\n" : '';

            case 'cz_image':
            case 'vc_single_image':
            case 'et_pb_image':
                $src = isset($a['image']) && ctype_digit($a['image']) ? ($this->immagine)((int) $a['image']) : ($a['src'] ?? null);

                if (! $src) {
                    return '';
                }

                $img = '<img src="'.e($src).'" alt="'.e($a['alt'] ?? '').'">';
                $url = $this->urlVc($a['link'] ?? '');

                return "\n\n<p>".($url ? '<a href="'.e($url).'">'.$img.'</a>' : $img)."</p>\n\n";

            case 'vc_gallery':
            case 'gallery':
            case 'vc_images_carousel':
            case 'cz_gallery':
                $ids = array_filter(array_map('intval', preg_split('/\s*,\s*/', $a['images'] ?? $a['ids'] ?? '')));

                if ($galleriaInline) {
                    $imgs = array_filter(array_map(fn (int $id) => ($this->immagine)($id), $ids));

                    return $imgs === [] ? '' : "\n\n<p>".implode(' ', array_map(fn ($src) => '<img src="'.e($src).'" alt="">', $imgs))."</p>\n\n";
                }

                array_push($this->galleria, ...$ids);

                return '';

            case 'vc_btn':
            case 'cz_button':
            case 'et_pb_button':
                $url = $this->urlVc($a['link'] ?? '') ?? ($a['button_url'] ?? null);
                $titolo = trim($a['title'] ?? $a['button_text'] ?? $a['text'] ?? '');

                if (! $url || $titolo === '') {
                    return '';
                }

                return "\n\n<p><a href=\"".e($url).'">'.e($titolo)."</a></p>\n\n";

            case 'vc_gmaps':
                $this->mappa ??= $this->decodificaMappa($a['link'] ?? '');

                return '';

            case 'vc_video':
            case 'embed':
            case 'video':
                $url = $a['link'] ?? $a['src'] ?? $a['mp4'] ?? trim(strip_tags($interno()));

                return $url ? "\n\n<p><a href=\"".e($url).'">'.e($url)."</a></p>\n\n" : '';

            case 'vc_raw_html':
                $grezzo = $interno();
                $decodificato = base64_decode(trim($grezzo), true);

                return "\n\n".($decodificato !== false ? rawurldecode($decodificato) : $grezzo)."\n\n";

            case 'vc_basic_grid':
            case 'vc_masonry_grid':
            case 'vc_empty_space':
            case 'vc_separator':
            case 'rev_slider':
            case 'rev_slider_vc':
            case 'contact-form-7':
            case 'download-attachments':
            case 'cz_separator':
            case 'cz_working_hours':
                return '';

            default:
                // Contenitori (righe, colonne, testo): resta il contenuto.
                return $nodo['figli'] === null ? '' : "\n\n".$interno()."\n\n";
        }
    }

    /**
     * Link nel formato di WPBakery: "url:https%3A%2F%2F...|title:...|target:...".
     */
    protected function urlVc(string $valore): ?string
    {
        if ($valore === '') {
            return null;
        }

        if (! str_starts_with($valore, 'url:')) {
            return filter_var($valore, FILTER_VALIDATE_URL) ? $valore : null;
        }

        $url = rawurldecode(explode('|', substr($valore, 4))[0]);

        return $url !== '' && $url !== '#' ? $url : null;
    }

    /**
     * WPBakery salva l'iframe di Google Maps come "#E-8_" + base64(urlencode(html)).
     */
    protected function decodificaMappa(string $valore): ?string
    {
        if (str_starts_with($valore, '#E-8_')) {
            $valore = rawurldecode((string) base64_decode(substr($valore, 5)));
        }

        return preg_match('/<iframe[^>]+src="([^"]+)"/i', $valore, $m) ? html_entity_decode($m[1]) : null;
    }

    /*
    |--------------------------------------------------------------------------
    | HTML
    |--------------------------------------------------------------------------
    */

    /**
     * Versione ridotta di wpautop(): i paragrafi separati da una riga vuota
     * diventano <p>, gli a capo singoli <br>.
     */
    public static function autop(string $testo): string
    {
        $testo = str_replace(["\r\n", "\r"], "\n", $testo);
        $testo = preg_replace('#<br\s*/?>\s*<br\s*/?>#i', "\n\n", $testo);
        $testo = preg_replace('#(<(?:'.static::BLOCCHI.')[\s/>])#i', "\n\n$1", $testo);
        $testo = preg_replace('#(</(?:'.static::BLOCCHI.')>)#i', "$1\n\n", $testo);

        $out = '';

        foreach (preg_split('/\n\s*\n/', $testo) as $pezzo) {
            $pezzo = trim($pezzo);

            if ($pezzo === '') {
                continue;
            }

            if (preg_match('#^</?(?:'.static::BLOCCHI.')[\s/>]#i', $pezzo)) {
                $out .= $pezzo."\n";
            } else {
                $out .= '<p>'.preg_replace('/\s*\n\s*/', "<br>\n", $pezzo)."</p>\n";
            }
        }

        return $out;
    }

    protected function pulisci(string $html): string
    {
        $html = static::autop($html);

        if (trim($html) === '') {
            return '';
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="radice">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $radice = $dom->getElementById('radice');

        // Via script, stili, form e incorporamenti del vecchio tema.
        foreach (iterator_to_array($xpath->query('//script|//style|//form|//noscript|//link|//meta')) as $nodo) {
            $nodo->parentNode?->removeChild($nodo);
        }

        // Video incorporati: restano come link.
        foreach (iterator_to_array($xpath->query('//iframe')) as $iframe) {
            /** @var DOMElement $iframe */
            $src = $iframe->getAttribute('src');
            $sostituto = $dom->createElement('p');

            if ($src !== '' && ! str_contains($src, 'google.com/maps')) {
                $a = $dom->createElement('a', $src);
                $a->setAttribute('href', $src);
                $sostituto->appendChild($a);
            } elseif ($src !== '') {
                $this->mappa ??= $src;
            }

            $iframe->parentNode?->replaceChild($sostituto, $iframe);
        }

        // Emoji di Facebook incollate come immagini: si toglie l'immagine.
        foreach (iterator_to_array($xpath->query('//img')) as $img) {
            /** @var DOMElement $img */
            $src = $img->getAttribute('src');

            if ($src === '' || str_contains($src, 'fbcdn.net') || str_contains($src, 's.w.org/images/core/emoji')) {
                $img->parentNode?->removeChild($img);

                continue;
            }

            $img->setAttribute('src', ($this->link)($src));
        }

        foreach (iterator_to_array($xpath->query('//a[@href]')) as $a) {
            /** @var DOMElement $a */
            $href = trim($a->getAttribute('href'));

            if ($href === '' || $href === '#' || $href === 'mailto:#') {
                $this->scarta($a);

                continue;
            }

            $a->setAttribute('href', ($this->link)($href));
        }

        // Attributi del vecchio tema.
        $tenuti = ['a' => ['href', 'title'], 'img' => ['src', 'alt'], 'td' => ['colspan', 'rowspan'], 'th' => ['colspan', 'rowspan'], 'ol' => ['start']];

        foreach (iterator_to_array($xpath->query('.//*', $radice)) as $el) {
            /** @var DOMElement $el */
            foreach (iterator_to_array($el->attributes) as $attr) {
                if (! in_array($attr->name, $tenuti[$el->nodeName] ?? [], true)) {
                    $el->removeAttribute($attr->name);
                }
            }
        }

        // Contenitori senza significato: span, div, font, center.
        foreach (iterator_to_array($xpath->query('.//span|.//font|.//center|.//div', $radice)) as $el) {
            $this->scarta($el);
        }

        // Paragrafi e titoli vuoti (spazi, &nbsp;, <br>).
        do {
            $tolti = 0;

            foreach (iterator_to_array($xpath->query('.//p|.//h1|.//h2|.//h3|.//h4|.//h5|.//h6|.//strong|.//em|.//b|.//i|.//li|.//ul|.//ol', $radice)) as $el) {
                if ($el->getElementsByTagName('img')->length === 0 && trim(str_replace("\u{00A0}", ' ', $el->textContent)) === '') {
                    $el->parentNode?->removeChild($el);
                    $tolti++;
                }
            }
        } while ($tolti > 0);

        // Un <p> dentro un <p> (autop su HTML già a paragrafi): si appiattisce.
        foreach (iterator_to_array($xpath->query('.//p[p]|.//p[ul]|.//p[ol]|.//p[h2]|.//p[h3]|.//p[h4]|.//p[blockquote]|.//p[table]', $radice)) as $el) {
            $this->scarta($el);
        }

        // <br> all'inizio o alla fine di un paragrafo.
        foreach (iterator_to_array($xpath->query('.//p', $radice)) as $p) {
            foreach (['firstChild', 'lastChild'] as $lato) {
                while ($p->{$lato} && ($p->{$lato}->nodeName === 'br' || ($p->{$lato}->nodeType === XML_TEXT_NODE && trim($p->{$lato}->textContent) === ''))) {
                    $p->removeChild($p->{$lato});
                }
            }
        }

        $out = '';

        foreach ($radice->childNodes as $figlio) {
            $out .= $dom->saveHTML($figlio);
        }

        $out = preg_replace("/\n{2,}/", "\n", $out);

        return trim(preg_replace('/(<\/(?:p|h[1-6]|ul|ol|blockquote|table)>)\s*/', "$1\n", $out));
    }

    /** Toglie l'elemento lasciando il suo contenuto al suo posto. */
    protected function scarta(DOMNode $el): void
    {
        $genitore = $el->parentNode;

        if (! $genitore) {
            return;
        }

        while ($el->firstChild) {
            $genitore->insertBefore($el->firstChild, $el);
        }

        $genitore->removeChild($el);
    }
}
