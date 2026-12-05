<?php

namespace App\Filament\Associazione\Pages\Tenancy;

use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Tenancy\EditTenantProfile;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Scheda dell'associazione modificabile dai suoi editor.
 * Nome, slug e pubblicazione restano al CAV (pannello /admin).
 */
class EditAssociationProfile extends EditTenantProfile
{
    public static function getLabel(): string
    {
        return 'Scheda associazione';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Presentazione')
                    ->schema([
                        Textarea::make('short_description')
                            ->label('Descrizione breve')
                            ->rows(3)
                            ->maxLength(500),
                        RichEditor::make('about')
                            ->label('Chi siamo'),
                    ]),
                Section::make('Contatti')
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
