<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasUploadedFiles;
use Illuminate\Database\Eloquent\Model;

/**
 * Testo di una pagina del portale ("il-progetto", "privacy").
 */
class PortalPage extends Model
{
    use HasSeo;
    use HasUploadedFiles;

    protected $fillable = ['slug', 'title', 'body'];

    public function uploadedFileAttributes(): array
    {
        return ['seo_image'];
    }

    public static function findBySlug(string $slug): ?self
    {
        return static::query()->where('slug', $slug)->first();
    }
}
