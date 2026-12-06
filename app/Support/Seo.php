<?php

namespace App\Support;

use App\Models\Association;
use App\Models\Post;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Meta tag e dati strutturati (JSON-LD) delle pagine pubbliche.
 *
 * Il layout di base costruisce un Seo con i valori della pagina e quelli
 * scritti dagli editor nei campi "SEO e condivisione" (trait HasSeo);
 * i campi vuoti ripiegano sui valori globali di Testi del portale → SEO e social.
 */
class Seo
{
    /** Luogo di tutte le associazioni e degli eventi, per gli indirizzi nei dati strutturati. */
    public const CITTA = 'Martina Franca';

    public string $siteName;

    public string $title;

    public string $description;

    public ?string $keywords;

    public ?string $image;

    public ?string $imageAlt;

    public string $canonical;

    public string $robots;

    public bool $indexable;

    /** @var list<array<string, mixed>> */
    public array $schema = [];

    /**
     * @param  array{title?: ?string, fullTitle?: ?string, description?: ?string, keywords?: ?string, image?: ?string, imageAlt?: ?string, noindex?: bool, type?: string, published?: ?CarbonInterface, modified?: ?CarbonInterface, source?: ?Model, schema?: list<array<string, mixed>>, breadcrumbs?: list<array{0: string, 1: string}>}  $page
     */
    public function __construct(public array $page = [])
    {
        $source = $page['source'] ?? null;
        $this->siteName = testo('nome').' · '.testo('luogo');

        $fullTitle = static::override($source, 'seo_title') ?? ($page['fullTitle'] ?? null);
        $this->title = $fullTitle ?? (filled($page['title'] ?? null) ? $page['title'].' · '.$this->siteName : testo('seo.titolo'));

        $this->description = static::plain(static::override($source, 'seo_description') ?? ($page['description'] ?? null) ?? testo('seo.descrizione'), 160);

        $this->keywords = static::keywords(static::override($source, 'seo_keywords'), $page['keywords'] ?? null, testo('seo.parole_chiave'));

        $this->image = ($source && method_exists($source, 'seoImageUrl') ? $source->seoImageUrl() : null)
            ?? ($page['image'] ?? null)
            ?? static::defaultImage();
        $this->imageAlt = $page['imageAlt'] ?? Str::before($this->title, ' · ');

        $this->canonical = static::canonical();

        // Le ricerche interne non vanno nell'indice: pagine quasi vuote e infinite.
        $noindex = ($page['noindex'] ?? false) || (bool) ($source?->getAttribute('noindex')) || filled(request()->query('q'));
        $this->indexable = static::siteIndexable() && ! $noindex;
        $this->robots = $this->indexable
            ? 'index, follow, max-image-preview:large, max-snippet:-1'
            : (static::siteIndexable() ? 'noindex, follow' : 'noindex, nofollow');

        $this->schema = $page['schema'] ?? [];

        if (count($page['breadcrumbs'] ?? []) > 1) {
            $this->schema[] = static::breadcrumbSchema($page['breadcrumbs']);
        }
    }

    public function type(): string
    {
        return $this->page['type'] ?? 'website';
    }

    public function twitterCard(): string
    {
        return $this->image ? 'summary_large_image' : 'summary';
    }

    /**
     * Blocchi <script type="application/ld+json">, già sicuri per l'HTML.
     */
    public function jsonLd(): HtmlString
    {
        return new HtmlString(collect($this->schema)
            ->filter()
            ->map(fn (array $data): string => '<script type="application/ld+json">'.static::encode(['@context' => 'https://schema.org'] + $data).'</script>')
            ->implode("\n    "));
    }

    /*
     * Valori di base.
     */

    public static function siteIndexable(): bool
    {
        return TestiPortale::attivo('seo.indicizza');
    }

    /**
     * Indirizzo canonico: senza parametri di filtro o di ricerca, tranne la
     * pagina degli archivi (la pagina 2 è un contenuto diverso dalla 1).
     */
    public static function canonical(): string
    {
        $url = url()->current();
        $page = (int) request()->query('page');

        return $page > 1 ? $url.'?page='.$page : $url;
    }

    public static function defaultImage(): ?string
    {
        $path = TestiPortale::grezzo('seo.immagine');

        return filled($path) ? Storage::disk('public')->url($path) : TestiPortale::logo();
    }

    /**
     * Unisce le parole chiave della pagina con quelle globali, senza doppioni.
     */
    public static function keywords(?string ...$lists): ?string
    {
        $words = collect($lists)
            ->filter()
            ->flatMap(fn (string $list): array => preg_split('/\s*[,;\n]\s*/u', $list) ?: [])
            ->map(fn (string $word): string => trim($word))
            ->filter()
            ->unique(fn (string $word): string => Str::lower($word))
            ->take(20);

        return $words->isEmpty() ? null : $words->implode(', ');
    }

    public static function plain(?string $text, int $limit): string
    {
        $text = html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />'], ' ', (string) $text)), ENT_QUOTES | ENT_HTML5);

        return Str::limit(trim(preg_replace('/\s+/u', ' ', $text)), $limit);
    }

    protected static function override(?Model $source, string $attribute): ?string
    {
        $value = $source?->getAttribute($attribute);

        return filled($value) ? trim((string) $value) : null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function encode(array $data): string
    {
        return json_encode(static::clean($data), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    }

    /**
     * Toglie i valori vuoti, così i dati strutturati non hanno campi nulli.
     *
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    protected static function clean(array $data): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $value = static::clean($value);
            }

            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            $clean[$key] = $value;
        }

        return array_is_list($data) ? array_values($clean) : $clean;
    }

    /*
     * Dati strutturati (schema.org).
     */

    /**
     * @param  list<array{0: string, 1: string}>  $items  [nome, indirizzo]
     * @return array<string, mixed>
     */
    public static function breadcrumbSchema(array $items): array
    {
        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($items)->values()->map(fn (array $item, int $i): array => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $item[0],
                'item' => $item[1],
            ])->all(),
        ];
    }

    /**
     * Il sito della rete (home del portale).
     *
     * @return array<string, mixed>
     */
    public static function websiteSchema(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => url('/').'#sito',
            'name' => testo('nome'),
            'alternateName' => testo('nome').' '.testo('luogo'),
            'url' => url('/'),
            'inLanguage' => 'it-IT',
            'description' => testo('seo.descrizione'),
            'publisher' => ['@id' => url('/').'#cav'],
        ];
    }

    /**
     * Il CAV, che coordina la rete e pubblica il portale.
     *
     * @return array<string, mixed>
     */
    public static function organizationSchema(): array
    {
        return [
            '@type' => 'NGO',
            '@id' => url('/').'#cav',
            'name' => testo('cav.nome'),
            'alternateName' => testo('cav.descrizione'),
            'url' => url('/'),
            'logo' => TestiPortale::logo(),
            'email' => testo('cav.email'),
            'telephone' => testo('cav.telefono'),
            'address' => static::address(testo('cav.indirizzo')),
            'areaServed' => ['@type' => 'City', 'name' => static::CITTA],
            'sameAs' => array_values(array_filter([testo('cav.facebook')])),
        ];
    }

    /**
     * Un'associazione della rete (home del mini sito).
     *
     * @return array<string, mixed>
     */
    public static function associationSchema(Association $association): array
    {
        $geo = $association->latitude && $association->longitude
            ? ['@type' => 'GeoCoordinates', 'latitude' => (float) $association->latitude, 'longitude' => (float) $association->longitude]
            : null;

        return [
            '@type' => 'NGO',
            '@id' => $association->url().'#associazione',
            'name' => $association->name,
            'url' => $association->url(),
            'description' => static::plain($association->seo_description ?: $association->short_description, 300),
            'logo' => $association->logoUrl(),
            'image' => $association->coverUrl(),
            'email' => $association->email,
            'telephone' => $association->phone,
            'address' => static::address($association->address),
            'geo' => $geo,
            'areaServed' => ['@type' => 'City', 'name' => static::CITTA],
            'knowsAbout' => $association->activity_area?->getLabel(),
            'sameAs' => array_values(array_filter([$association->website, $association->facebook_url, $association->instagram_url])),
            'memberOf' => ['@type' => 'NGO', '@id' => url('/').'#cav', 'name' => testo('cav.nome'), 'url' => url('/')],
        ];
    }

    /**
     * Un evento (Event) o una notizia (NewsArticle).
     *
     * @return array<string, mixed>
     */
    public static function postSchema(Post $post): array
    {
        $association = $post->association;
        $organizer = ['@type' => 'NGO', '@id' => $association->url().'#associazione', 'name' => $association->name, 'url' => $association->url()];
        $images = array_values(array_filter([$post->seoImageUrl(), $post->imageUrl(), ...array_slice($post->galleryUrls(), 0, 3)]));
        $description = static::plain($post->seo_description ?: $post->summary(300), 300);

        if ($post->isEvent() && $post->event_starts_at) {
            return [
                '@type' => 'Event',
                'name' => $post->title,
                'description' => $description,
                'url' => $post->url(),
                'image' => $images,
                'startDate' => $post->event_starts_at->toIso8601String(),
                'endDate' => $post->event_ends_at?->toIso8601String(),
                'eventStatus' => 'https://schema.org/EventScheduled',
                'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
                'location' => [
                    '@type' => 'Place',
                    'name' => $post->event_location ?: ($post->event_address ?: static::CITTA),
                    'address' => static::address($post->event_address ?: $post->event_location ?: $association->address)
                        ?? ['@type' => 'PostalAddress', 'addressLocality' => static::CITTA, 'addressRegion' => 'TA', 'addressCountry' => 'IT'],
                ],
                'organizer' => $organizer,
                'isAccessibleForFree' => true,
                'inLanguage' => 'it-IT',
                'keywords' => $post->seo_keywords,
            ];
        }

        return [
            '@type' => 'NewsArticle',
            'headline' => Str::limit($post->title, 110),
            'description' => $description,
            'url' => $post->url(),
            'mainEntityOfPage' => $post->url(),
            'image' => $images,
            'datePublished' => $post->published_at?->toIso8601String(),
            'dateModified' => ($post->updated_at ?? $post->published_at)?->toIso8601String(),
            'author' => $organizer,
            'publisher' => $organizer + ['logo' => $association->logoUrl()],
            'inLanguage' => 'it-IT',
            'keywords' => $post->seo_keywords,
        ];
    }

    /**
     * @return array<string, string>|null
     */
    protected static function address(?string $street): ?array
    {
        if (blank($street)) {
            return null;
        }

        return [
            '@type' => 'PostalAddress',
            'streetAddress' => Str::of($street)->replaceMatches('/,?\s*'.preg_quote(static::CITTA, '/').'.*$/iu', '')->trim()->toString() ?: $street,
            'addressLocality' => static::CITTA,
            'addressRegion' => 'TA',
            'addressCountry' => 'IT',
        ];
    }
}
