<?php

namespace App\Filament\Associazione\Resources\Pages;

use App\Enums\PublicationStatus;
use App\Filament\Associazione\Resources\Pages\Pages\CreatePage;
use App\Filament\Associazione\Resources\Pages\Pages\EditPage;
use App\Filament\Associazione\Resources\Pages\Pages\ListPages;
use App\Filament\Support\SeoFields;
use App\Filament\Support\SlugInput;
use App\Filament\Support\Uploads;
use App\Models\Page;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Pagine libere del mini sito, oltre alle sezioni fisse
 * (Chi siamo e Contatti si compilano nella scheda associazione).
 */
class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static ?string $slug = 'pagine';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'Pagine';

    protected static ?string $modelLabel = 'pagina';

    protected static ?string $pluralModelLabel = 'Pagine';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->description('"Chi siamo" e "Contatti" si modificano dalla scheda associazione. Qui crei le pagine in più, come "Biblioteca" o "Regolamento".')
                    ->schema([
                        SlugInput::title(),
                        SlugInput::contentSlug(),
                        ToggleButtons::make('status')
                            ->label('Stato')
                            ->options(PublicationStatus::class)
                            ->default(PublicationStatus::Draft)
                            ->inline()
                            ->required(),
                        Toggle::make('show_in_menu')
                            ->label('Mostra nel menu del mini sito')
                            ->default(true),
                        TextInput::make('sort_order')
                            ->label('Ordine nel menu')
                            ->numeric()
                            ->minValue(0)
                            ->default(0),
                        RichEditor::make('body')
                            ->label('Testo')
                            ->columnSpanFull()
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory(fn (): string => Uploads::directory('pagine'))
                            ->fileAttachmentsVisibility('public'),
                    ]),
                SeoFields::section(fn (): string => Uploads::directory('seo'), 'questa pagina'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('title')->label('Titolo')->searchable()->sortable(),
                TextColumn::make('slug')->label('Indirizzo')->prefix('/')->color('gray'),
                TextColumn::make('status')->label('Stato')->badge(),
                IconColumn::make('show_in_menu')->label('Nel menu')->boolean(),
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
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
