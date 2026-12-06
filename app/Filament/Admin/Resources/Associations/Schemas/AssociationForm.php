<?php

namespace App\Filament\Admin\Resources\Associations\Schemas;

use App\Filament\Support\AssociationProfileFields;
use App\Models\Association;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AssociationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Associazione')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nome')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, ?string $state, Get $get, Set $set): void {
                                if ($operation === 'create' && blank($get('slug'))) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('slug')
                            ->label('Indirizzo del mini sito')
                            ->prefix(fn (): string => url('/').'/')
                            ->helperText('Cambiarlo rompe i link già condivisi.')
                            ->required()
                            ->maxLength(100)
                            ->alphaDash()
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->unique(ignoreRecord: true)
                            ->rule(fn () => Rule::notIn(Association::reservedSlugs()))
                            ->validationMessages([
                                'not_in' => 'Questo indirizzo è riservato al portale.',
                                'regex' => 'Usa solo lettere minuscole, numeri e trattini.',
                            ]),
                        Toggle::make('is_published')
                            ->label('Pubblicata')
                            ->helperText('Le associazioni non pubblicate non compaiono nel portale.'),
                        Toggle::make('always_visible')
                            ->label('Mostra sempre nell\'elenco')
                            ->helperText('Di norma un\'associazione compare nell\'elenco solo quando ha pubblicato almeno un contenuto.'),
                        TextInput::make('sort_order')
                            ->label('Ordine')
                            ->numeric()
                            ->minValue(0)
                            ->default(0),
                    ]),
                AssociationProfileFields::presentation(),
                AssociationProfileFields::contacts(),
                AssociationProfileFields::seo(),
            ]);
    }
}
