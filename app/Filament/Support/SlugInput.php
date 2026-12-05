<?php

namespace App\Filament\Support;

use App\Support\ContentSlug;
use Closure;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Campi titolo + indirizzo per i contenuti dei mini siti.
 */
class SlugInput
{
    public static function title(string $label = 'Titolo'): TextInput
    {
        return TextInput::make('title')
            ->label($label)
            ->required()
            ->maxLength(255)
            ->live(onBlur: true)
            ->afterStateUpdated(function (string $operation, ?string $state, Get $get, Set $set): void {
                if ($operation === 'create' && blank($get('slug'))) {
                    $associationId = Filament::getTenant()?->getKey();

                    $set('slug', $associationId
                        ? ContentSlug::unique($associationId, (string) $state)
                        : Str::slug((string) $state));
                }
            });
    }

    /**
     * Indirizzo condiviso tra articoli e pagine: /{associazione}/{slug}.
     */
    public static function contentSlug(): TextInput
    {
        return static::base()
            ->rule(fn (?Model $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                $associationId = Filament::getTenant()?->getKey() ?? $record?->getAttribute('association_id');

                if (ContentSlug::isReserved((string) $value)) {
                    $fail('Questo indirizzo è riservato a una sezione del mini sito.');
                } elseif ($associationId && ContentSlug::isTaken($associationId, (string) $value, $record)) {
                    $fail('Un altro articolo o pagina usa già questo indirizzo.');
                }
            });
    }

    /**
     * Indirizzo unico solo tra i record dello stesso tipo (es. album).
     */
    public static function scopedSlug(): TextInput
    {
        return static::base()->scopedUnique(ignoreRecord: true);
    }

    protected static function base(): TextInput
    {
        return TextInput::make('slug')
            ->label('Indirizzo')
            ->prefix(fn (): string => '/'.(Filament::getTenant()?->getAttribute('slug') ?? '').'/')
            ->required()
            ->maxLength(150)
            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
            ->validationMessages([
                'regex' => 'Usa solo lettere minuscole, numeri e trattini.',
            ]);
    }
}
