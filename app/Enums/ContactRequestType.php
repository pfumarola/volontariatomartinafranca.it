<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Tipo di richiesta arrivata da un modulo pubblico.
 */
enum ContactRequestType: string implements HasColor, HasLabel
{
    /** "Iscriviti ad una associazione": aspirante volontario. */
    case Volunteer = 'volontario';

    /** "Iscrivi la tua associazione": un'associazione chiede di entrare nella rete. */
    case AssociationSignup = 'iscrizione-associazione';

    /** Messaggio generico dal modulo contatti (portale o mini sito). */
    case Contact = 'contatto';

    public function getLabel(): string
    {
        return match ($this) {
            self::Volunteer => 'Aspirante volontario',
            self::AssociationSignup => 'Iscrizione associazione',
            self::Contact => 'Messaggio',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Volunteer => 'success',
            self::AssociationSignup => 'info',
            self::Contact => 'gray',
        };
    }
}
