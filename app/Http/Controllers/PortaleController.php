<?php

namespace App\Http\Controllers;

use App\Enums\ActivityArea;
use App\Models\Association;
use App\Models\PortalPage;
use App\Models\Post;
use App\Support\TestiPortale;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pagine del portale: home, elenco associazioni, eventi della rete
 * e pagine di testo.
 */
class PortaleController extends Controller
{
    public function home(): View
    {
        $upcoming = Post::withoutAssociationScope()
            ->visibleOnPortal()
            ->upcoming()
            ->with('association')
            ->limit(3)
            ->get();

        // Nessun evento in programma: si mostrano le ultime novità della rete.
        $latest = $upcoming->isEmpty()
            ? Post::withoutAssociationScope()->visibleOnPortal()->archive()->with('association')->limit(3)->get()
            : new Collection;

        $associations = Association::query()->visibleInDirectory()->ordered()->get();
        $memberCount = Association::query()->where('is_published', true)->count();

        return view('portale.home', [
            'photos' => $this->networkPhotos($associations),
            'upcoming' => $upcoming,
            'latest' => $latest,
            'associations' => $associations,
            'areas' => $this->areasOf($associations),
            'memberLabel' => TestiPortale::associazioni($memberCount),
            'volunteerAssociations' => Association::query()->acceptingVolunteers()->ordered()->get(['id', 'name']),
        ]);
    }

    /**
     * Foto vere della rete per l'apertura della home: le copertine degli
     * eventi più recenti e, se non bastano, quelle delle associazioni.
     * Niente immagini di repertorio: senza foto l'apertura è solo testo.
     *
     * @param  Collection<int, Association>  $associations
     * @return list<array{url: string, alt: string}>
     */
    private function networkPhotos(Collection $associations, int $count = 3): array
    {
        $fromPosts = Post::withoutAssociationScope()
            ->visibleOnPortal()
            ->whereNotNull('featured_image')
            ->with('association')
            ->latestPublished()
            ->limit(12)
            ->get()
            ->map(fn (Post $post): array => ['url' => $post->imageUrl(), 'alt' => $post->title.', '.$post->association->name]);

        $fromCovers = $associations
            ->filter(fn (Association $association): bool => filled($association->cover_image))
            ->map(fn (Association $association): array => ['url' => $association->coverUrl(), 'alt' => $association->name]);

        return $fromPosts->concat($fromCovers)->unique('url')->take($count)->values()->all();
    }

    public function associazioni(Request $request): View
    {
        $all = Association::query()->visibleInDirectory()->ordered()->get();
        $area = ActivityArea::tryFrom((string) $request->query('ambito'));

        return view('portale.associazioni', [
            'associations' => $area ? $all->where('activity_area', $area)->values() : $all,
            'areas' => $this->areasOf($all),
            'currentArea' => $area,
            'total' => $all->count(),
        ]);
    }

    public function eventi(Request $request): View
    {
        $associations = Association::query()->visibleInDirectory()->ordered()->get(['id', 'name', 'slug']);
        $association = $associations->firstWhere('slug', (string) $request->query('associazione'));
        $term = trim((string) $request->query('q'));

        $base = fn () => Post::withoutAssociationScope()
            ->visibleOnPortal()
            ->when($association, fn ($query) => $query->where('association_id', $association->id))
            ->search($term)
            ->with('association');

        return view('portale.eventi', [
            'upcoming' => $base()->upcoming()->get(),
            'archive' => $base()->archive()->paginate(config('portale.per_pagina'))->withQueryString(),
            'associations' => $associations,
            'currentAssociation' => $association,
            'term' => $term,
        ]);
    }

    public function progetto(): View
    {
        return view('portale.progetto', [
            'memberCount' => Association::query()->where('is_published', true)->count(),
            'page' => PortalPage::findBySlug('il-progetto'),
        ]);
    }

    public function privacy(): View
    {
        return view('portale.privacy', [
            'page' => PortalPage::findBySlug('privacy'),
        ]);
    }

    /**
     * Ambiti presenti tra le associazioni dell'elenco, nell'ordine dell'enum.
     *
     * @param  Collection<int, Association>  $associations
     * @return list<ActivityArea>
     */
    protected function areasOf(Collection $associations): array
    {
        $present = $associations->pluck('activity_area')->filter()->map->value->unique()->all();

        return array_values(array_filter(ActivityArea::cases(), fn (ActivityArea $area): bool => in_array($area->value, $present, true)));
    }
}
