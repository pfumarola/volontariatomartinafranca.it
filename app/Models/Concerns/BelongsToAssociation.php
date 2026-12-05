<?php

namespace App\Models\Concerns;

use App\Models\Association;
use App\Models\Scopes\AssociationScope;
use App\Support\CurrentAssociation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Da usare su ogni contenuto che appartiene a un mini sito
 * (articoli, pagine, documenti...). Richiede la colonna `association_id`.
 *
 * - filtra le query sull'associazione corrente;
 * - compila `association_id` alla creazione;
 * - Model::withoutAssociationScope() per le query trasversali
 *   (es. gli eventi di tutta la rete sul portale).
 */
trait BelongsToAssociation
{
    public static function bootBelongsToAssociation(): void
    {
        static::addGlobalScope(new AssociationScope);

        static::creating(function ($model): void {
            $current = app(CurrentAssociation::class);

            if (blank($model->association_id) && $current->check()) {
                $model->association_id = $current->id();
            }
        });
    }

    /**
     * @return BelongsTo<Association, $this>
     */
    public function association(): BelongsTo
    {
        return $this->belongsTo(Association::class);
    }

    /**
     * @return Builder<static>
     */
    public static function withoutAssociationScope(): Builder
    {
        return static::query()->withoutGlobalScope(AssociationScope::class);
    }
}
