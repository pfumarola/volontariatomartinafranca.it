<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Testo di una pagina del portale ("il-progetto", "privacy").
 */
class PortalPage extends Model
{
    protected $fillable = ['slug', 'title', 'body'];

    public static function findBySlug(string $slug): ?self
    {
        return static::query()->where('slug', $slug)->first();
    }
}
