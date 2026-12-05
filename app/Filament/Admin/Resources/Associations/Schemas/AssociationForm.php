<?php

namespace App\Filament\Admin\Resources\Associations\Schemas;

use App\Models\Association;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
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
                        TextInput::make('sort_order')
                            ->label('Ordine')
                            ->numeric()
                            ->minValue(0)
                            ->default(0),
                    ]),
                Section::make('Presentazione')
                    ->collapsible()
                    ->schema([
                        Textarea::make('short_description')
                            ->label('Descrizione breve')
                            ->rows(3)
                            ->maxLength(500),
                        RichEditor::make('about')
                            ->label('Chi siamo'),
                    ]),
                Section::make('Contatti')
                    ->collapsible()
                    ->columns(2)
                    ->schema([
                        TextInput::make('address')->label('Indirizzo')->maxLength(255),
                        TextInput::make('phone')->label('Telefono')->tel()->maxLength(255),
                        TextInput::make('email')->label('Email')->email()->maxLength(255),
                        TextInput::make('website')->label('Sito web')->url()->maxLength(255),
                        TextInput::make('facebook_url')->label('Pagina Facebook')->url()->maxLength(255),
                    ]),
            ]);
    }
}
