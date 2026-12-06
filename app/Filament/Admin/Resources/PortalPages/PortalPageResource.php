<?php

namespace App\Filament\Admin\Resources\PortalPages;

use App\Filament\Admin\Resources\PortalPages\Pages\EditPortalPage;
use App\Filament\Admin\Resources\PortalPages\Pages\ListPortalPages;
use App\Filament\Support\SeoFields;
use App\Models\PortalPage;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Testo delle pagine fisse del portale ("Il progetto", "Privacy").
 * Le righe sono create dalla migrazione: qui si modificano soltanto.
 */
class PortalPageResource extends Resource
{
    protected static ?string $model = PortalPage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Portale';

    protected static ?string $navigationLabel = 'Pagine del portale';

    protected static ?string $modelLabel = 'pagina del portale';

    protected static ?string $pluralModelLabel = 'pagine del portale';

    protected static ?string $slug = 'pagine-del-portale';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 2;

    /** Indirizzo pubblico di ogni pagina. */
    public static function publicUrl(PortalPage $page): ?string
    {
        return match ($page->slug) {
            'il-progetto' => route('progetto'),
            'privacy' => route('privacy'),
            default => null,
        };
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Text::make('Titolo, etichetta e pulsanti della pagina si cambiano in Testi del portale. Se il testo è vuoto il sito mostra un riassunto provvisorio.')
                    ->color('gray'),
                RichEditor::make('body')
                    ->label('Testo')
                    ->fileAttachmentsDisk('public')
                    ->fileAttachmentsDirectory('portale/pagine')
                    ->fileAttachmentsVisibility('public'),
                SeoFields::section('portale/seo', 'questa pagina'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->paginated(false)
            ->columns([
                TextColumn::make('title')->label('Pagina'),
                TextColumn::make('slug')->label('Indirizzo')->prefix('/')->color('gray'),
                TextColumn::make('updated_at')->label('Modificata')->since(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPortalPages::route('/'),
            'edit' => EditPortalPage::route('/{record}/edit'),
        ];
    }
}
