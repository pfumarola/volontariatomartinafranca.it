<?php

namespace App\Http\Controllers;

use App\Models\Association;
use App\Models\Page;
use App\Models\PortalPage;
use App\Models\Post;
use App\Support\MiniSitoMenu;
use App\Support\Seo;
use Carbon\CarbonInterface;
use Illuminate\Http\Response;

/**
 * robots.txt e sitemap.xml, generati dai contenuti pubblicati.
 */
class SeoController extends Controller
{
    public function robots(): Response
    {
        $lines = ['User-agent: *'];

        if (Seo::siteIndexable()) {
            $lines = [...$lines,
                // Pannelli e parti tecniche: niente da indicizzare.
                'Disallow: /admin',
                'Disallow: /gestione',
                'Disallow: /livewire',
                // Ricerche interne: pagine infinite e quasi vuote.
                'Disallow: /*?q=',
                'Disallow: /*&q=',
                '',
                'Sitemap: '.route('sitemap'),
            ];
        } else {
            // Copia di prova: tutto fuori dai motori di ricerca.
            $lines[] = 'Disallow: /';
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $urls = Seo::siteIndexable() ? [...$this->portalUrls(), ...$this->miniSiteUrls()] : [];

        return response()
            ->view('seo.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /**
     * @return list<array{loc: string, lastmod?: ?CarbonInterface, priority?: string, image?: ?string}>
     */
    protected function portalUrls(): array
    {
        $latestPost = $this->toDate(Post::withoutAssociationScope()->visibleOnPortal()->max('updated_at'));
        $pages = PortalPage::query()->get()->keyBy('slug');

        $urls = [
            ['loc' => route('home'), 'lastmod' => $latestPost, 'priority' => '1.0'],
            ['loc' => route('associazioni'), 'lastmod' => $this->toDate(Association::query()->where('is_published', true)->max('updated_at')), 'priority' => '0.9'],
            ['loc' => route('eventi'), 'lastmod' => $latestPost, 'priority' => '0.9'],
            ['loc' => route('moduli.volontario'), 'priority' => '0.8'],
            ['loc' => route('moduli.iscrizione-associazione'), 'priority' => '0.5'],
            ['loc' => route('moduli.contatto'), 'priority' => '0.5'],
        ];

        foreach (['il-progetto' => route('progetto'), 'privacy' => route('privacy')] as $slug => $loc) {
            $page = $pages->get($slug);

            if (! $page?->noindex) {
                $urls[] = ['loc' => $loc, 'lastmod' => $page?->updated_at, 'priority' => $slug === 'privacy' ? '0.2' : '0.7'];
            }
        }

        return $urls;
    }

    /**
     * Mini siti in elenco e non nascosti, con le sezioni del menu, gli
     * articoli e le pagine libere pubblicate.
     *
     * @return list<array{loc: string, lastmod?: ?CarbonInterface, priority?: string, image?: ?string}>
     */
    protected function miniSiteUrls(): array
    {
        $urls = [];

        $associations = Association::query()->visibleInDirectory()->where('noindex', false)->ordered()->get();

        foreach ($associations as $association) {
            foreach (MiniSitoMenu::for($association) as $i => $item) {
                $urls[] = [
                    'loc' => $item['url'],
                    'lastmod' => $i === 0 ? $association->updated_at : null,
                    'priority' => $i === 0 ? '0.8' : '0.6',
                    'image' => $i === 0 ? ($association->coverUrl() ?? $association->logoUrl()) : null,
                ];
            }

            $inMenu = collect($urls)->pluck('loc')->all();

            $association->posts()->published()->where('noindex', false)->latestPublished()
                ->get(['id', 'association_id', 'slug', 'featured_image', 'updated_at', 'published_at'])
                ->each(function (Post $post) use ($association, &$urls): void {
                    $post->setRelation('association', $association);
                    $urls[] = ['loc' => $post->url(), 'lastmod' => $post->updated_at, 'priority' => '0.6', 'image' => $post->imageUrl()];
                });

            $association->pages()->published()->where('noindex', false)
                ->get(['id', 'association_id', 'slug', 'updated_at'])
                ->reject(fn (Page $page): bool => in_array($association->url($page->slug), $inMenu, true))
                ->each(function (Page $page) use ($association, &$urls): void {
                    $urls[] = ['loc' => $association->url($page->slug), 'lastmod' => $page->updated_at, 'priority' => '0.5'];
                });
        }

        return $urls;
    }

    protected function toDate(mixed $value): ?CarbonInterface
    {
        return $value ? now()->parse($value) : null;
    }
}
