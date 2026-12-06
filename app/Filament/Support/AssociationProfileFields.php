<?php

namespace App\Filament\Support;

use App\Enums\ActivityArea;
use App\Models\Association;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

/**
 * Sezioni della scheda associazione condivise tra il pannello CAV e la
 * scheda modificabile dagli editor.
 */
class AssociationProfileFields
{
    public static function presentation(): Section
    {
        return Section::make('Presentazione')
            ->collapsible()
            ->columns(2)
            ->schema([
                Select::make('activity_area')
                    ->label('Ambito')
                    ->options(ActivityArea::class)
                    ->helperText('Serve a filtrare l\'elenco delle associazioni.'),
                Toggle::make('accepts_volunteers')
                    ->label('Cerchiamo volontari')
                    ->helperText('L\'associazione compare nel modulo per aspiranti volontari.')
                    ->default(true)
                    ->inline(false),
                Textarea::make('short_description')
                    ->label('Descrizione breve')
                    ->helperText('Una o due frasi per l\'elenco delle associazioni e la home del mini sito.')
                    ->rows(3)
                    ->maxLength(500)
                    ->columnSpanFull(),
                RichEditor::make('about')
                    ->label('Chi siamo')
                    ->columnSpanFull(),
                static::upload('logo', 'Logo')
                    ->imageEditor()
                    ->helperText('Meglio quadrato, in PNG o WebP con fondo trasparente.'),
                static::upload('cover_image', 'Immagine di copertina')
                    ->imageEditor()
                    ->helperText('Orizzontale, almeno 1600 px di larghezza.'),
            ]);
    }

    public static function contacts(): Section
    {
        return Section::make('Contatti')
            ->collapsible()
            ->columns(2)
            ->schema([
                TextInput::make('address')->label('Indirizzo della sede')->maxLength(255)->columnSpanFull(),
                TextInput::make('phone')->label('Telefono')->tel()->maxLength(255),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->maxLength(255)
                    ->helperText('Riceve le richieste degli aspiranti volontari e i messaggi dal mini sito.'),
                TextInput::make('website')->label('Sito web')->url()->maxLength(255),
                TextInput::make('facebook_url')->label('Pagina Facebook')->url()->maxLength(255),
                TextInput::make('instagram_url')->label('Profilo Instagram')->url()->maxLength(255),
                TextInput::make('latitude')
                    ->label('Latitudine')
                    ->numeric()
                    ->minValue(-90)
                    ->maxValue(90)
                    ->helperText('Per la mappa nella pagina Contatti. Da Google Maps: clic destro sul punto, poi copia le coordinate.'),
                TextInput::make('longitude')
                    ->label('Longitudine')
                    ->numeric()
                    ->minValue(-180)
                    ->maxValue(180),
            ]);
    }

    public static function seo(): Section
    {
        return SeoFields::section(fn (?Association $record): string => Uploads::directory('seo', $record), 'il mini sito')
            ->description('Come il mini sito compare su Google e quando il link viene condiviso. Valgono per la home del mini sito; descrizione, parole chiave e immagine fanno anche da base per le altre pagine. Tutto facoltativo: se lasci vuoto il sito usa nome, descrizione breve e copertina.');
    }

    protected static function upload(string $name, string $label): FileUpload
    {
        return FileUpload::make($name)
            ->label($label)
            ->disk('public')
            ->visibility('public')
            ->directory(fn (?Association $record): string => Uploads::directory('profilo', $record))
            ->image()
            ->maxSize(8 * 1024);
    }
}
