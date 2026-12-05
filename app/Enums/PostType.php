<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Tipo di articolo: una notizia ha solo la data di pubblicazione,
 * un evento ha anche data, ora e luogo propri.
 */
enum PostType: string implements HasColor, HasLabel
{
    case News = 'news';
    case Event = 'evento';

    public function getLabel(): string
    {
        return match ($this) {
            self::News => 'Notizia',
            self::Event => 'Evento',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::News => 'gray',
            self::Event => 'primary',
        };
    }
}
