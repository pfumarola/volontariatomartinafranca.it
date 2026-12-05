<?php

namespace App\Models\Scopes;

use App\Support\CurrentAssociation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Limita le query all'associazione corrente, se ce n'è una.
 * Senza associazione corrente (portale, pannello CAV, console) non filtra.
 */
class AssociationScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $current = app(CurrentAssociation::class);

        if ($current->check()) {
            $builder->where($model->qualifyColumn('association_id'), $current->id());
        }
    }
}
