<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Models\Concerns\BelongsToAssociation;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasUploadedFiles;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Pagina libera di un mini sito (es. "Biblioteca", "Premio Generosità").
 * "Chi siamo" e "Contatti" vengono dalla scheda dell'associazione.
 */
class Page extends Model
{
    use BelongsToAssociation;

    /** @use HasFactory<PageFactory> */
    use HasFactory;

    use HasSeo;
    use HasUploadedFiles;

    protected $fillable = [
        'association_id',
        'title',
        'slug',
        'body',
        'status',
        'show_in_menu',
        'sort_order',
    ];

    protected $attributes = [
        'status' => 'bozza',
    ];

    protected function casts(): array
    {
        return [
            'status' => PublicationStatus::class,
            'show_in_menu' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function uploadedFileAttributes(): array
    {
        return ['seo_image'];
    }

    /**
     * @param  Builder<Page>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), PublicationStatus::Published->value);
    }

    /**
     * @param  Builder<Page>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('title');
    }
}
