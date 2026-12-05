<?php

namespace App\Support;

use App\Models\Page;
use App\Models\Post;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Articoli e pagine libere condividono lo spazio di indirizzi
 * /{associazione}/{slug}: uno slug deve essere unico tra entrambi e non
 * può coincidere con una sezione fissa del mini sito.
 */
class ContentSlug
{
    /**
     * @return list<string>
     */
    public static function reserved(): array
    {
        return config('associations.reserved_content_slugs', []);
    }

    public static function isReserved(string $slug): bool
    {
        return in_array($slug, static::reserved(), true);
    }

    public static function isTaken(int $associationId, string $slug, ?Model $ignore = null): bool
    {
        foreach ([Post::class, Page::class] as $class) {
            $query = $class::withoutAssociationScope()
                ->where('association_id', $associationId)
                ->where('slug', $slug);

            if ($ignore instanceof $class && $ignore->exists) {
                $query->whereKeyNot($ignore->getKey());
            }

            if ($query->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Slug libero a partire da un titolo: "assemblea", "assemblea-2", ...
     */
    public static function unique(int $associationId, string $title, ?Model $ignore = null): string
    {
        $base = Str::slug($title) ?: 'contenuto';
        $slug = $base;
        $i = 2;

        while (static::isReserved($slug) || static::isTaken($associationId, $slug, $ignore)) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
