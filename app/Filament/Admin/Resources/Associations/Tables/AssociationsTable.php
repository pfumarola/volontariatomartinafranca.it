<?php

namespace App\Filament\Admin\Resources\Associations\Tables;

use App\Models\Association;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class AssociationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->modifyQueryUsing(fn ($query) => $query->withCount('users'))
            ->columns([
                TextColumn::make('name')
                    ->label('Nome')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->label('Indirizzo')
                    ->prefix('/')
                    ->searchable()
                    ->color('gray'),
                IconColumn::make('is_published')
                    ->label('Pubblicata')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('users_count')
                    ->label('Editor')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('sort_order')
                    ->label('Ordine')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_published')->label('Pubblicata'),
            ])
            ->recordActions([
                Action::make('gestisci')
                    ->label('Gestisci contenuti')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Association $record): string => Filament::getPanel('associazione')->getUrl($record)),
                EditAction::make(),
            ]);
    }
}
