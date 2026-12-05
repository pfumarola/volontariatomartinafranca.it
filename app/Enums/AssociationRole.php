<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Ruolo di un utente all'interno di una singola associazione
 * (colonna `role` della tabella pivot `association_user`).
 */
enum AssociationRole: string implements HasLabel
{
    case Editor = 'editor';

    public function getLabel(): string
    {
        return match ($this) {
            self::Editor => 'Editor',
        };
    }
}
