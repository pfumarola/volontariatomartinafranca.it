<?php

namespace App\Models;

use App\Enums\PostType;
use App\Enums\PublicationStatus;
use App\Models\Concerns\BelongsToAssociation;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasUploadedFiles;
use Carbon\CarbonInterface;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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

    use HasSeo;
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
        return ['featured_image', 'gallery', 'seo_image'];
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
     * Contenuti visibili sul portale: pubblicati, di associazioni pubblicate.
     * Da usare con withoutAssociationScope() per le query su tutta la rete.
     *
     * @param  Builder<Post>  $query
     */
    public function scopeVisibleOnPortal(Builder $query): void
    {
        $query->published()->whereHas('association', fn (Builder $query) => $query->where('is_published', true));
    }

    /**
     * Archivio: notizie ed eventi già passati, dal più recente
     * (per gli eventi conta la data dell'evento).
     *
     * @param  Builder<Post>  $query
     */
    public function scopeArchive(Builder $query): void
    {
        $query->where(function (Builder $query): void {
            $query->where($query->qualifyColumn('type'), PostType::News->value)
                ->orWhere(function (Builder $query): void {
                    $query->where($query->qualifyColumn('type'), PostType::Event->value)
                        ->where(function (Builder $query): void {
                            $query->where('event_ends_at', '<', now())
                                ->orWhere(function (Builder $query): void {
                                    $query->whereNull('event_ends_at')
                                        ->where(fn (Builder $query) => $query->whereNull('event_starts_at')->orWhere('event_starts_at', '<', now()->startOfDay()));
                                });
                        });
                });
        })->orderByRaw('coalesce(event_starts_at, published_at) desc')->orderByDesc('id');
    }

    /**
     * Ricerca semplice nel titolo e nel riassunto.
     *
     * @param  Builder<Post>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $like = '%'.$term.'%';

        $query->where(fn (Builder $query) => $query->where('title', 'like', $like)->orWhere('excerpt', 'like', $like));
    }

    /**
     * @param  Builder<Post>  $query
     */
    public function scopeLatestPublished(Builder $query): void
    {
        $query->orderByDesc('published_at')->orderByDesc('id');
    }
    /*
     * Aiuti per il sito pubblico.
     */

    public function url(): string
    {
        return url($this->association->slug.'/'.$this->slug);
    }

    public function imageUrl(): ?string
    {
        return $this->featured_image ? Storage::disk(static::uploadsDisk())->url($this->featured_image) : null;
    }

    /**
     * @return list<string>
     */
    public function galleryUrls(): array
    {
        $disk = Storage::disk(static::uploadsDisk());

        return array_values(array_map(fn (string $path): string => $disk->url($path), static::filePaths($this->gallery)));
    }

    /**
     * Riassunto per gli elenchi: quello scritto a mano o l'inizio del testo.
     */
    public function summary(int $limit = 180): string
    {
        $text = $this->excerpt ?: html_entity_decode(strip_tags((string) $this->body), ENT_QUOTES | ENT_HTML5);

        return Str::limit(trim(preg_replace('/\s+/u', ' ', $text)), $limit);
    }

    /**
     * Data di riferimento negli elenchi: quella dell'evento o della pubblicazione.
     */
    public function displayDate(): ?CarbonInterface
    {
        return $this->isEvent() && $this->event_starts_at ? $this->event_starts_at : $this->published_at;
    }

    public function hasStartTime(): bool
    {
        return $this->event_starts_at !== null && $this->event_starts_at->format('H:i') !== '00:00';
    }
}
