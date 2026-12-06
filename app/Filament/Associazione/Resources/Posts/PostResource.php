<?php

namespace App\Filament\Associazione\Resources\Posts;

use App\Enums\PostType;
use App\Enums\PublicationStatus;
use App\Filament\Associazione\Resources\Posts\Pages\CreatePost;
use App\Filament\Associazione\Resources\Posts\Pages\EditPost;
use App\Filament\Associazione\Resources\Posts\Pages\ListPosts;
use App\Filament\Support\SeoFields;
use App\Filament\Support\SlugInput;
use App\Filament\Support\Uploads;
use App\Models\Post;
use App\Support\ContentSlug;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static ?string $slug = 'articoli';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static ?string $navigationLabel = 'Notizie ed eventi';

    protected static ?string $modelLabel = 'articolo';

    protected static ?string $pluralModelLabel = 'Notizie ed eventi';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 1;

    public static function isEvent(Get $get): bool
    {
        $type = $get('type');

        return ($type instanceof PostType ? $type : PostType::tryFrom((string) $type)) === PostType::Event;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Section::make()
                            ->schema([
                                ToggleButtons::make('type')
                                    ->label('Tipo')
                                    ->options(PostType::class)
                                    ->default(PostType::News)
                                    ->inline()
                                    ->required()
                                    ->live(),
                                SlugInput::title(),
                                SlugInput::contentSlug(),
                                Textarea::make('excerpt')
                                    ->label('Riassunto')
                                    ->helperText('Due o tre righe mostrate negli elenchi e nelle anteprime social.')
                                    ->rows(3)
                                    ->maxLength(500),
                                RichEditor::make('body')
                                    ->label('Testo')
                                    ->fileAttachmentsDisk('public')
                                    ->fileAttachmentsDirectory(fn (): string => Uploads::directory('articoli'))
                                    ->fileAttachmentsVisibility('public'),
                            ]),
                        Section::make('Evento')
                            ->description('Quando e dove si svolge. È diverso dalla data di pubblicazione.')
                            ->visible(fn (Get $get): bool => static::isEvent($get))
                            ->columns(2)
                            ->schema([
                                DateTimePicker::make('event_starts_at')
                                    ->label('Inizio')
                                    ->seconds(false)
                                    ->required(fn (Get $get): bool => static::isEvent($get)),
                                DateTimePicker::make('event_ends_at')
                                    ->label('Fine')
                                    ->seconds(false)
                                    ->afterOrEqual('event_starts_at')
                                    ->helperText('Facoltativa.'),
                                TextInput::make('event_location')
                                    ->label('Luogo')
                                    ->placeholder('Es. Chiostro di San Domenico')
                                    ->maxLength(255)
                                    ->required(fn (Get $get): bool => static::isEvent($get)),
                                TextInput::make('event_address')
                                    ->label('Indirizzo')
                                    ->placeholder('Es. Piazza Plebiscito, Martina Franca')
                                    ->maxLength(255),
                            ]),
                        Section::make('Foto')
                            ->collapsible()
                            ->schema([
                                Uploads::images('gallery', 'articoli')
                                    ->label('Galleria dell\'articolo'),
                            ]),
                        SeoFields::section(fn (): string => Uploads::directory('seo'), 'questo articolo'),
                    ]),
                Group::make()
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        Section::make('Pubblicazione')
                            ->schema([
                                ToggleButtons::make('status')
                                    ->label('Stato')
                                    ->options(PublicationStatus::class)
                                    ->default(PublicationStatus::Draft)
                                    ->inline()
                                    ->required(),
                                DateTimePicker::make('published_at')
                                    ->label('Data di pubblicazione')
                                    ->seconds(false)
                                    ->helperText('Vuota = adesso. Una data futura programma la pubblicazione.'),
                            ]),
                        Section::make('Immagine in evidenza')
                            ->schema([
                                Uploads::image('featured_image', 'articoli')
                                    ->hiddenLabel(),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                ImageColumn::make('featured_image')
                    ->label('')
                    ->disk('public')
                    ->square()
                    ->imageSize(40),
                TextColumn::make('title')
                    ->label('Titolo')
                    ->searchable()
                    ->sortable()
                    ->limit(60),
                TextColumn::make('type')
                    ->label('Tipo')
                    ->badge(),
                TextColumn::make('event_starts_at')
                    ->label('Data evento')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->label('Stato')
                    ->badge(),
                TextColumn::make('published_at')
                    ->label('Pubblicato il')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('type')->label('Tipo')->options(PostType::class),
                SelectFilter::make('status')->label('Stato')->options(PublicationStatus::class),
            ])
            ->recordActions([
                EditAction::make(),
                ReplicateAction::make()
                    ->label('Duplica')
                    ->excludeAttributes(['slug', 'published_at', 'featured_image', 'gallery', 'seo_image'])
                    ->beforeReplicaSaved(function (Post $replica): void {
                        $replica->title = $replica->title.' (copia)';
                        $replica->status = PublicationStatus::Draft;
                        $replica->slug = ContentSlug::unique($replica->association_id, $replica->title);
                    })
                    ->successRedirectUrl(fn (Post $replica): string => static::getUrl('edit', ['record' => $replica])),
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
            'index' => ListPosts::route('/'),
            'create' => CreatePost::route('/create'),
            'edit' => EditPost::route('/{record}/edit'),
        ];
    }
}
