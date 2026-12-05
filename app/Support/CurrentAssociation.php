<?php

namespace App\Support;

use App\Models\Association;

/**
 * Tiene traccia dell'associazione "corrente" per la richiesta in corso.
 *
 * Viene impostata dal pannello di gestione (tenant di Filament) e, nelle
 * fasi successive, dal middleware che risolve l'associazione dallo slug
 * nell'URL pubblico. I modelli che usano BelongsToAssociation si filtrano
 * automaticamente su di essa.
 */
class CurrentAssociation
{
    protected ?Association $association = null;

    public function set(?Association $association): void
    {
        $this->association = $association;
    }

    public function get(): ?Association
    {
        return $this->association;
    }

    public function id(): ?int
    {
        return $this->association?->getKey();
    }

    public function check(): bool
    {
        return $this->association !== null;
    }

    public function forget(): void
    {
        $this->association = null;
    }
}
