<?php

namespace App\Http\Controllers;

use App\Models\Association;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pagine pubbliche del mini sito di un'associazione. L'associazione arriva
 * già verificata dal middleware ResolveMiniSito.
 */
class MiniSitoController extends Controller
{
    public function home(Association $association): View
    {
        $upcoming = $association->posts()->published()->upcoming()->limit(3)->get();

        return view('associazione.home', [
            'upcoming' => $upcoming,
            'latest' => $association->posts()->published()->archive()->limit($upcoming->isEmpty() ? 3 : 2)->get(),
            'documents' => $association->documents()->published()->ordered()->limit(4)->get(),
        ]);
    }

    public function chiSiamo(Association $association): View
    {
        return view('associazione.chi-siamo');
    }

    public function eventi(Request $request, Association $association): View
    {
        $term = trim((string) $request->query('q'));
        $year = (int) $request->query('anno') ?: null;

        $years = $association->posts()->published()
            ->get(['published_at', 'event_starts_at'])
            ->map(fn (Post $post) => $post->displayDate()?->year)
            ->filter()->unique()->sortDesc()->values();

        $archive = $association->posts()->published()->archive()->search($term)
            ->when($year, fn ($query) => $query->whereRaw(
                'coalesce(event_starts_at, published_at) between ? and ?',
                [now()->setDate($year, 1, 1)->startOfDay(), now()->setDate($year, 12, 31)->endOfDay()],
            ))
            ->paginate(config('portale.per_pagina'))
            ->withQueryString();

        return view('associazione.eventi', [
            'upcoming' => $association->posts()->published()->upcoming()->search($term)->get(),
            'archive' => $archive,
            'years' => $years,
            'currentYear' => $year,
            'term' => $term,
        ]);
    }

    public function galleria(Association $association): View
    {
        return view('associazione.galleria', [
            'galleries' => $association->galleries()->published()->ordered()->get()
                ->filter(fn ($gallery) => $gallery->imageUrls() !== []),
            'posts' => $association->posts()->published()->latestPublished()->get()
                ->filter(fn (Post $post) => $post->imageUrl() || $post->galleryUrls() !== []),
        ]);
    }

    public function documenti(Association $association): View
    {
        return view('associazione.documenti', [
            'documents' => $association->documents()->published()->ordered()->get(),
        ]);
    }

    /**
     * /{associazione}/{slug}: un articolo o una pagina libera, come su WordPress.
     */
    public function contenuto(Association $association, string $slug): View
    {
        $post = $association->posts()->published()->where('slug', $slug)->first();

        if ($post) {
            $post->setRelation('association', $association);

            $newer = $association->posts()->published()
                ->where(fn ($query) => $query->where('published_at', '>', $post->published_at)
                    ->orWhere(fn ($query) => $query->where('published_at', $post->published_at)->where('id', '>', $post->id)))
                ->orderBy('published_at')->orderBy('id')->first(['id', 'slug', 'title', 'association_id']);

            $older = $association->posts()->published()
                ->where(fn ($query) => $query->where('published_at', '<', $post->published_at)
                    ->orWhere(fn ($query) => $query->where('published_at', $post->published_at)->where('id', '<', $post->id)))
                ->latestPublished()->first(['id', 'slug', 'title', 'association_id']);

            foreach ([$newer, $older] as $other) {
                $other?->setRelation('association', $association);
            }

            return view('associazione.articolo', compact('post', 'newer', 'older'));
        }

        $page = $association->pages()->published()->where('slug', $slug)->firstOrFail();

        return view('associazione.pagina', compact('page'));
    }
}
