<?php

namespace App\Filament\Admin\Resources\ContactRequests;

use App\Enums\ContactRequestStatus;
use App\Filament\Admin\Resources\ContactRequests\Pages\EditContactRequest;
use App\Filament\Admin\Resources\ContactRequests\Pages\ListContactRequests;
use App\Filament\Support\ContactRequestSchema;
use App\Models\ContactRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Tutte le richieste dai moduli pubblici: aspiranti volontari,
 * iscrizioni di nuove associazioni e messaggi di contatto.
 */
class ContactRequestResource extends Resource
{
    protected static ?string $model = ContactRequest::class;

    protected static ?string $slug = 'richieste';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static ?string $navigationLabel = 'Richieste';

    protected static ?string $modelLabel = 'richiesta';

    protected static ?string $pluralModelLabel = 'Richieste';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()->where('status', ContactRequestStatus::New)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function form(Schema $schema): Schema
    {
        return ContactRequestSchema::form($schema, showAssociation: true);
    }

    public static function table(Table $table): Table
    {
        return ContactRequestSchema::table($table, showAssociation: true);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContactRequests::route('/'),
            'edit' => EditContactRequest::route('/{record}/edit'),
        ];
    }
}
