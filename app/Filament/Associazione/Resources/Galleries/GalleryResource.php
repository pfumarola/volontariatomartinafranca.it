<?php

namespace App\Filament\Associazione\Resources\Galleries;

use App\Filament\Associazione\Resources\Galleries\Pages\CreateGallery;
use App\Filament\Associazione\Resources\Galleries\Pages\EditGallery;
use App\Filament\Associazione\Resources\Galleries\Pages\ListGalleries;
use App\Filament\Support\SlugInput;
use App\Filament\Support\Uploads;
use App\Models\Gallery;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Album fotografici. La pagina "Galleria" del mini sito mostrerà
 * questi album insieme alle foto degli articoli.
 */
class GalleryResource extends Resource
{
    protected static ?string $model = Gallery::class;

    protected static ?string $slug = 'album';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?string $navigationLabel = 'Galleria';

    protected static ?string $modelLabel = 'album';

    protected static ?string $pluralModelLabel = 'Album';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        SlugInput::title('Titolo dell\'album'),
                        SlugInput::scopedSlug()
                            ->prefix(fn (): string => '/'.(Filament::getTenant()?->getAttribute('slug') ?? '').'/galleria/'),
                        DatePicker::make('taken_on')->label('Data'),
                        Toggle::make('is_published')->label('Pubblicato')->default(true)->inline(false),
                        Textarea::make('description')->label('Descrizione')->rows(2)->maxLength(1000)->columnSpanFull(),
                        Uploads::images('images', 'galleria')
                            ->label('Foto')
                            ->required()
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('images')
                    ->label('')
                    ->disk('public')
                    ->square()
                    ->imageSize(40)
                    ->stacked()
                    ->limit(3),
                TextColumn::make('title')->label('Titolo')->searchable()->sortable(),
                TextColumn::make('photos_count')
                    ->label('Foto')
                    ->state(fn (Gallery $record): int => count($record->images ?? [])),
                TextColumn::make('taken_on')->label('Data')->date('d/m/Y')->sortable()->placeholder('—'),
                IconColumn::make('is_published')->label('Pubblicato')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGalleries::route('/'),
            'create' => CreateGallery::route('/create'),
            'edit' => EditGallery::route('/{record}/edit'),
        ];
    }
}
