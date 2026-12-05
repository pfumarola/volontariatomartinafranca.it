<?php

namespace App\Models;

use App\Enums\PostType;
use App\Enums\PublicationStatus;
use App\Models\Concerns\BelongsToAssociation;
use App\Models\Concerns\HasUploadedFiles;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Notizia o evento di un'associazione.
 *
 * La data di pubblicazione (`published_at`) è distinta da quella
 * dell'evento (`event_starts_at` / `event_ends_at`): un evento può essere
 * annunciato settimane prima che si svolga.
 */
class Post extends Model
{
    use BelongsToAssociation;

    /** @use HasFactory<PostFactory> */
    use HasFactory;

    use HasUploadedFiles;

    protected $fillable = [
        'association_id',
        'type',
        'title',
        'slug',
        'excerpt',
        'body',
        'featured_image',
        'gallery',
        'status',
        'published_at',
        'event_starts_at',
        'event_ends_at',
        'event_location',
        'event_address',
    ];

    protected $attributes = [
        'type' => 'news',
        'status' => 'bozza',
    ];

    protected function casts(): array
    {
        return [
            'type' => PostType::class,
            'status' => PublicationStatus::class,
            'gallery' => 'array',
            'published_at' => 'datetime',
            'event_starts_at' => 'datetime',
            'event_ends_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Post $post): void {
            // Pubblicando senza data, la data è "adesso".
            if ($post->status === PublicationStatus::Published && $post->published_at === null) {
                $post->published_at = now();
            }

            // Le notizie non hanno dati di evento.
            if ($post->type === PostType::News) {
                $post->event_starts_at = null;
                $post->event_ends_at = null;
                $post->event_location = null;
                $post->event_address = null;
            }
        });
    }

    public function uploadedFileAttributes(): array
    {
        return ['featured_image', 'gallery'];
    }

    public function isEvent(): bool
    {
        return $this->type === PostType::Event;
    }

    public function isPublished(): bool
    {
        return $this->status === PublicationStatus::Published
            && $this->published_at !== null
            && $this->published_at->lte(now());
    }

    /**
     * Pubblicati e con data di pubblicazione già raggiunta
     * (una data futura equivale a una pubblicazione programmata).
     *
     * @param  Builder<Post>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), PublicationStatus::Published->value)
            ->whereNotNull($query->qualifyColumn('published_at'))
            ->where($query->qualifyColumn('published_at'), '<=', now());
    }

    /**
     * @param  Builder<Post>  $query
     */
    public function scopeEvents(Builder $query): void
    {
        $query->where($query->qualifyColumn('type'), PostType::Event->value);
    }

    /**
     * Eventi non ancora conclusi, dal più vicino.
     *
     * @param  Builder<Post>  $query
     */
    public function scopeUpcoming(Builder $query): void
    {
        $query->events()
            ->where(function (Builder $query): void {
                $query->where('event_ends_at', '>=', now())
                    ->orWhere(function (Builder $query): void {
                        $query->whereNull('event_ends_at')
                            ->where('event_starts_at', '>=', now()->startOfDay());
                    });
            })
            ->orderBy('event_starts_at');
    }

    /**
     * Eventi conclusi, dal più recente.
     *
     * @param  Builder<Post>  $query
     */
    public function scopePast(Builder $query): void
    {
        $query->events()
            ->where(function (Builder $query): void {
                $query->where('event_ends_at', '<', now())
                    ->orWhere(function (Builder $query): void {
                        $query->whereNull('event_ends_at')
                            ->where('event_starts_at', '<', now()->startOfDay());
                    });
            })
            ->orderByDesc('event_starts_at');
    }

    /**
     * @param  Builder<Post>  $query
     */
    public function scopeLatestPublished(Builder $query): void
    {
        $query->orderByDesc('published_at')->orderByDesc('id');
    }
}
