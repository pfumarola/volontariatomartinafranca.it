<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PublicationStatus: string implements HasColor, HasLabel
{
    case Draft = 'bozza';
    case Published = 'pubblicato';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => 'Bozza',
            self::Published => 'Pubblicato',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Published => 'success',
        };
    }
}
