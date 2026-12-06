<?php

namespace App\Models;

use App\Enums\ActivityArea;
use App\Enums\AssociationRole;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasUploadedFiles;
use App\Models\Scopes\AssociationScope;
use Database\Factories\AssociationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Un'associazione è il "tenant" del progetto: ogni mini sito appartiene a
 * un'associazione, e tutti i contenuti futuri avranno un `association_id`.
 */
class Association extends Model
{
    /** @use HasFactory<AssociationFactory> */
    use HasFactory;

    use HasSeo;
    use HasUploadedFiles;

    protected $fillable = [
        'name',
        'slug',
        'activity_area',
        'short_description',
        'about',
        'logo',
        'cover_image',
        'address',
        'phone',
        'email',
        'website',
        'facebook_url',
        'instagram_url',
        'map_embed',
        'latitude',
        'longitude',
        'is_published',
        'accepts_volunteers',
        'always_visible',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'activity_area' => ActivityArea::class,
            'is_published' => 'boolean',
            'accepts_volunteers' => 'boolean',
            'always_visible' => 'boolean',
            'sort_order' => 'integer',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function editors(): BelongsToMany
    {
        return $this->users()->wherePivot('role', AssociationRole::Editor->value);
    }

    public function uploadedFileAttributes(): array
    {
        return ['logo', 'cover_image', 'seo_image'];
    }

    /*
     * Contenuti del mini sito. Le relazioni ignorano lo scope
     * sull'associazione corrente: partono già da questa associazione.
     */

    /**
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class)->withoutGlobalScope(AssociationScope::class);
    }

    /**
     * @return HasMany<Page, $this>
     */
    public function pages(): HasMany
    {
        return $this->hasMany(Page::class)->withoutGlobalScope(AssociationScope::class);
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class)->withoutGlobalScope(AssociationScope::class);
    }

    /**
     * @return HasMany<Gallery, $this>
     */
    public function galleries(): HasMany
    {
        return $this->hasMany(Gallery::class)->withoutGlobalScope(AssociationScope::class);
    }

    /**
     * @return HasMany<ContactRequest, $this>
     */
    public function contactRequests(): HasMany
    {
        return $this->hasMany(ContactRequest::class)->withoutGlobalScope(AssociationScope::class);
    }

    /**
     * Associazioni da mostrare nell'elenco pubblico: pubblicate dal CAV e
     * con almeno un contenuto pubblicato (articolo, pagina libera,
     * documento o album). Il CAV può forzarne la visibilità con
     * `always_visible`.
     *
     * @param  Builder<Association>  $query
     */
    public function scopeVisibleInDirectory(Builder $query): void
    {
        $query->where('is_published', true)
            ->where(function (Builder $query): void {
                $query->where('always_visible', true)
                    ->orWhereHas('posts', fn (Builder $query) => $query->published())
                    ->orWhereHas('pages', fn (Builder $query) => $query->published())
                    ->orWhereHas('documents', fn (Builder $query) => $query->published())
                    ->orWhereHas('galleries', fn (Builder $query) => $query->published());
            });
    }

    /**
     * Associazioni che si possono scegliere nel modulo per aspiranti volontari.
     *
     * @param  Builder<Association>  $query
     */
    public function scopeAcceptingVolunteers(Builder $query): void
    {
        $query->where('is_published', true)->where('accepts_volunteers', true);
    }

    public function isVisibleInDirectory(): bool
    {
        return static::query()->whereKey($this->getKey())->visibleInDirectory()->exists();
    }

    /**
     * @param  Builder<Association>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }

    /*
     * Aiuti per il sito pubblico.
     */

    public function url(string $section = ''): string
    {
        return url(trim($this->slug.'/'.$section, '/'));
    }

    public function logoUrl(): ?string
    {
        return $this->logo ? Storage::disk(static::uploadsDisk())->url($this->logo) : null;
    }

    public function coverUrl(): ?string
    {
        return $this->cover_image ? Storage::disk(static::uploadsDisk())->url($this->cover_image) : null;
    }

    /**
     * Sigla mostrata al posto del logo: "CAV", "AIDA", "MF" per "Misericordia Martina Franca".
     */
    public function initials(): string
    {
        $words = array_values(array_filter(
            preg_split('/[^\pL\pN]+/u', $this->name) ?: [],
            fn (string $word): bool => $word !== '' && ! in_array(Str::lower($word), ['di', 'del', 'della', 'dei', 'delle', 'per', 'e', 'la', 'il', 'odv', 'aps'], true),
        ));

        if ($words === []) {
            return '?';
        }

        if (Str::length($words[0]) <= 4 && Str::upper($words[0]) === $words[0] && ! is_numeric($words[0])) {
            return $words[0];
        }

        return Str::upper(Str::substr($words[0], 0, 1).Str::substr($words[1] ?? '', 0, 1));
    }

    /**
     * Link alla mappa: coordinate se ci sono, altrimenti l'indirizzo.
     */
    public function mapUrl(): ?string
    {
        if ($this->latitude && $this->longitude) {
            return "https://www.openstreetmap.org/?mlat={$this->latitude}&mlon={$this->longitude}#map=17/{$this->latitude}/{$this->longitude}";
        }

        if ($this->address) {
            return 'https://www.openstreetmap.org/search?query='.rawurlencode($this->address.', Martina Franca');
        }

        return null;
    }

    public function telephoneHref(): ?string
    {
        return $this->phone ? 'tel:'.preg_replace('/[^0-9+]/', '', $this->phone) : null;
    }

    /**
     * Slug che non possono essere usati da un'associazione perché
     * coincidono con percorsi del portale o di sistema.
     *
     * @return list<string>
     */
    public static function reservedSlugs(): array
    {
        return config('associations.reserved_slugs', []);
    }
}
