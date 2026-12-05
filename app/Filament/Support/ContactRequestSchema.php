<?php

namespace App\Filament\Support;

use App\Enums\ContactRequestStatus;
use App\Enums\ContactRequestType;
use App\Models\ContactRequest;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Scheda e tabella delle richieste dai moduli pubblici, comuni ai due
 * pannelli. I dati inviati dal pubblico sono in sola lettura: si
 * modificano solo stato e note interne.
 */
class ContactRequestSchema
{
    public static function form(Schema $schema, bool $showAssociation): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Richiesta')
                    ->columnSpan(['lg' => 2])
                    ->columns(2)
                    ->schema([
                        TextEntry::make('type')->label('Tipo')->badge(),
                        TextEntry::make('created_at')->label('Ricevuta il')->dateTime('d/m/Y H:i'),
                        TextEntry::make('name')->label('Nome'),
                        TextEntry::make('email')
                            ->label('Email')
                            ->url(fn (ContactRequest $record): string => 'mailto:'.$record->email)
                            ->copyable(),
                        TextEntry::make('phone')
                            ->label('Telefono')
                            ->placeholder('—')
                            ->url(fn (ContactRequest $record): ?string => $record->phone ? 'tel:'.preg_replace('/[^0-9+]/', '', $record->phone) : null),
                        TextEntry::make('association.name')
                            ->label('Associazione scelta')
                            ->placeholder('Nessuna preferenza')
                            ->visible($showAssociation),
                        TextEntry::make('association_name')
                            ->label('Associazione da iscrivere')
                            ->visible(fn (ContactRequest $record): bool => $record->type === ContactRequestType::AssociationSignup),
                        TextEntry::make('subject')
                            ->label('Oggetto')
                            ->visible(fn (ContactRequest $record): bool => filled($record->subject)),
                        TextEntry::make('message')
                            ->label('Messaggio')
                            ->placeholder('—')
                            ->columnSpanFull()
                            ->prose(),
                        TextEntry::make('privacy_accepted_at')
                            ->label('Consenso privacy')
                            ->dateTime('d/m/Y H:i'),
                    ]),
                Section::make('Gestione')
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        ToggleButtons::make('status')
                            ->label('Stato')
                            ->options(ContactRequestStatus::class)
                            ->required(),
                        Textarea::make('notes')
                            ->label('Note interne')
                            ->helperText('Visibili solo a chi gestisce il pannello.')
                            ->rows(5)
                            ->maxLength(5000),
                    ]),
            ]);
    }

    public static function table(Table $table, bool $showAssociation): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Ricevuta')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('type')->label('Tipo')->badge(),
                TextColumn::make('name')->label('Nome')->searchable(),
                TextColumn::make('email')->label('Email')->searchable()->toggleable(),
                TextColumn::make('association.name')
                    ->label('Associazione')
                    ->placeholder('—')
                    ->visible($showAssociation)
                    ->toggleable(),
                TextColumn::make('association_name')
                    ->label('Da iscrivere')
                    ->placeholder('—')
                    ->visible($showAssociation)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')->label('Stato')->badge()->sortable(),
            ])
            ->filters(array_filter([
                SelectFilter::make('status')->label('Stato')->options(ContactRequestStatus::class),
                SelectFilter::make('type')->label('Tipo')->options(ContactRequestType::class),
                $showAssociation
                    ? SelectFilter::make('association')->label('Associazione')->relationship('association', 'name')->searchable()->preload()
                    : null,
            ]))
            ->recordActions([
                Action::make('chiudi')
                    ->label('Segna chiusa')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('gray')
                    ->visible(fn (ContactRequest $record): bool => $record->status !== ContactRequestStatus::Closed)
                    ->action(fn (ContactRequest $record) => $record->update(['status' => ContactRequestStatus::Closed])),
                EditAction::make()->label('Apri'),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
