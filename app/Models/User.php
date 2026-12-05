<?php

namespace App\Models;

use App\Enums\AssociationRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable implements FilamentUser, HasTenants
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * `is_super_admin` non è assegnabile in massa: si imposta solo
     * esplicitamente (pannello CAV o comando app:crea-super-admin).
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'legacy_password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<Association, $this>
     */
    public function associations(): BelongsToMany
    {
        return $this->belongsToMany(Association::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_super_admin;
    }

    public function isEditorOf(Association $association): bool
    {
        return $this->associations()
            ->whereKey($association->getKey())
            ->wherePivot('role', AssociationRole::Editor->value)
            ->exists();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->isSuperAdmin(),
            'associazione' => $this->isSuperAdmin() || $this->associations()->exists(),
            default => false,
        };
    }

    /**
     * Associazioni selezionabili nel pannello: tutte per il super admin,
     * solo le proprie per gli editor.
     *
     * @return Collection<int, Association>
     */
    public function getTenants(Panel $panel): Collection
    {
        if ($this->isSuperAdmin()) {
            return Association::query()->ordered()->get();
        }

        return $this->associations()->ordered()->get();
    }

    public function canAccessTenant(Model $tenant): bool
    {
        if (! $tenant instanceof Association) {
            return false;
        }

        return $this->isSuperAdmin()
            || $this->associations()->whereKey($tenant->getKey())->exists();
    }
}
