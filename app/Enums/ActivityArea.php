<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Ambito di attività di un'associazione, usato per filtrare l'elenco
 * pubblico e per orientare gli aspiranti volontari.
 */
enum ActivityArea: string implements HasLabel
{
    case Sanitario = 'sanitario';
    case Sociale = 'sociale';
    case ProtezioneCivile = 'protezione-civile';
    case Ambiente = 'ambiente';
    case Animali = 'animali';
    case Cultura = 'cultura';
    case Cittadinanza = 'cittadinanza';
    case Sport = 'sport';
    case Altro = 'altro';

    public function getLabel(): string
    {
        return match ($this) {
            self::Sanitario => 'Sanitario e soccorso',
            self::Sociale => 'Sociale e assistenza',
            self::ProtezioneCivile => 'Protezione civile',
            self::Ambiente => 'Ambiente',
            self::Animali => 'Tutela degli animali',
            self::Cultura => 'Cultura e territorio',
            self::Cittadinanza => 'Diritti e cittadinanza attiva',
            self::Sport => 'Sport e tempo libero',
            self::Altro => 'Altro',
        };
    }
}
