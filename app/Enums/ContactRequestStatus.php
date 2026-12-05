<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ContactRequestStatus: string implements HasColor, HasLabel
{
    case New = 'nuova';
    case InProgress = 'in-corso';
    case Closed = 'chiusa';

    public function getLabel(): string
    {
        return match ($this) {
            self::New => 'Nuova',
            self::InProgress => 'In corso',
            self::Closed => 'Chiusa',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'warning',
            self::InProgress => 'info',
            self::Closed => 'gray',
        };
    }
}
