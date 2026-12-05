<?php

namespace App\Models;

use App\Enums\AssociationRole;
use Database\Factories\AssociationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Un'associazione è il "tenant" del progetto: ogni mini sito appartiene a
 * un'associazione, e tutti i contenuti futuri avranno un `association_id`.
 */
class Association extends Model
{
    /** @use HasFactory<AssociationFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'short_description',
        'about',
        'address',
        'phone',
        'email',
        'website',
        'facebook_url',
        'map_embed',
        'is_published',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'sort_order' => 'integer',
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

    /**
     * @param  Builder<Association>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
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
