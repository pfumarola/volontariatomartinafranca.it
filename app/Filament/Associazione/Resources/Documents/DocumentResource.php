<?php

namespace App\Filament\Associazione\Resources\Documents;

use App\Filament\Associazione\Resources\Documents\Pages\CreateDocument;
use App\Filament\Associazione\Resources\Documents\Pages\EditDocument;
use App\Filament\Associazione\Resources\Documents\Pages\ListDocuments;
use App\Filament\Support\Uploads;
use App\Models\Document;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DocumentResource extends Resource
{
    protected static ?string $model = Document::class;

    protected static ?string $slug = 'documenti';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperClip;

    protected static ?string $navigationLabel = 'Documenti';

    protected static ?string $modelLabel = 'documento';

    protected static ?string $pluralModelLabel = 'Documenti';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 3;

    /** @var list<string> */
    public const ACCEPTED_TYPES = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.oasis.opendocument.text',
        'application/vnd.oasis.opendocument.spreadsheet',
        'image/jpeg',
        'image/png',
    ];

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title')
                            ->label('Titolo')
                            ->required()
                            ->maxLength(255),
                        DatePicker::make('document_date')
                            ->label('Data del documento')
                            ->helperText('Es. data di approvazione del bilancio.'),
                        FileUpload::make('file')
                            ->label('File')
                            ->required()
                            ->disk('public')
                            ->visibility('public')
                            ->directory(fn (): string => Uploads::directory('documenti'))
                            ->preserveFilenames(false)
                            ->storeFileNamesIn('original_name')
                            ->acceptedFileTypes(self::ACCEPTED_TYPES)
                            ->maxSize(20 * 1024)
                            ->helperText('PDF, Word, Excel, OpenDocument o immagini, massimo 20 MB.')
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->label('Descrizione')
                            ->rows(2)
                            ->maxLength(1000)
                            ->columnSpanFull(),
                        Toggle::make('is_published')
                            ->label('Pubblicato')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('title')->label('Titolo')->searchable()->sortable(),
                TextColumn::make('original_name')
                    ->label('File')
                    ->formatStateUsing(fn (Document $record): string => $record->extension())
                    ->badge()
                    ->color('gray'),
                TextColumn::make('size')
                    ->label('Dimensione')
                    ->formatStateUsing(fn (Document $record): ?string => $record->humanSize()),
                TextColumn::make('document_date')->label('Data')->date('d/m/Y')->sortable()->placeholder('—'),
                IconColumn::make('is_published')->label('Pubblicato')->boolean(),
            ])
            ->recordActions([
                Action::make('scarica')
                    ->label('Apri')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(fn (Document $record): string => $record->url(), shouldOpenInNewTab: true),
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
            'index' => ListDocuments::route('/'),
            'create' => CreateDocument::route('/create'),
            'edit' => EditDocument::route('/{record}/edit'),
        ];
    }
}
