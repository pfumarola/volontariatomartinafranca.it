<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAssociation;
use App\Models\Concerns\HasUploadedFiles;
use Database\Factories\GalleryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Album fotografico di un'associazione. La pagina "Galleria" del mini sito
 * mostrerà gli album e le foto degli articoli.
 */
class Gallery extends Model
{
    use BelongsToAssociation;

    /** @use HasFactory<GalleryFactory> */
    use HasFactory;

    use HasUploadedFiles;

    protected $fillable = [
        'association_id',
        'title',
        'slug',
        'description',
        'images',
        'taken_on',
        'is_published',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'images' => 'array',
            'taken_on' => 'date',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function uploadedFileAttributes(): array
    {
        return ['images'];
    }

    public function coverImage(): ?string
    {
        return $this->images[0] ?? null;
    }

    /**
     * @param  Builder<Gallery>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_published'), true);
    }

    /**
     * @param  Builder<Gallery>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderByDesc('taken_on')->orderByDesc('id');
    }

    /**
     * @return list<string>
     */
    public function imageUrls(): array
    {
        $disk = Storage::disk(static::uploadsDisk());

        return array_values(array_map(fn (string $path): string => $disk->url($path), static::filePaths($this->images)));
    }
}
