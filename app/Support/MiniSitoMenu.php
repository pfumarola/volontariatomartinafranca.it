<?php

namespace App\Support;

use App\Models\Association;

/**
 * Voci del menu di un mini sito. Le sezioni vuote (nessun evento, nessuna
 * foto, nessun documento) non compaiono, così il menu sul telefono resta
 * corto; gli indirizzi restano comunque raggiungibili.
 */
class MiniSitoMenu
{
    /**
     * @return list<array{label: string, url: string, active: bool}>
     */
    public static function for(Association $association): array
    {
        $posts = $association->posts()->published();

        $items = [
            ['Home', $association->url(), true],
            ['Chi siamo', $association->url('chi-siamo'), filled(strip_tags((string) $association->about))],
            ['Eventi', $association->url('eventi'), (clone $posts)->exists()],
            ['Galleria', $association->url('galleria'), static::hasPhotos($association)],
            ['Documenti', $association->url('documenti'), $association->documents()->published()->exists()],
        ];

        foreach ($association->pages()->published()->where('show_in_menu', true)->ordered()->get(['slug', 'title']) as $page) {
            $items[] = [$page->title, $association->url($page->slug), true];
        }

        $items[] = ['Contatti', $association->url('contatti'), true];

        $current = rtrim(request()->url(), '/');

        return array_values(array_map(
            fn (array $item): array => [
                'label' => $item[0],
                'url' => $item[1],
                'active' => $current === rtrim($item[1], '/'),
            ],
            array_filter($items, fn (array $item): bool => $item[2]),
        ));
    }

    public static function hasPhotos(Association $association): bool
    {
        return $association->galleries()->published()->whereNotNull('images')->where('images', '!=', '[]')->exists()
            || $association->posts()->published()
                ->where(fn ($query) => $query->whereNotNull('featured_image')
                    ->orWhere(fn ($query) => $query->whereNotNull('gallery')->where('gallery', '!=', '[]')))
                ->exists();
    }
}
