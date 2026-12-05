<?php

namespace App\Filament\Admin\Resources\Users\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->modifyQueryUsing(fn ($query) => $query->with('associations'))
            ->columns([
                TextColumn::make('name')
                    ->label('Nome')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                IconColumn::make('is_super_admin')
                    ->label('Super admin')
                    ->boolean(),
                TextColumn::make('associations.name')
                    ->label('Associazioni')
                    ->badge()
                    ->limitList(3),
            ])
            ->filters([
                TernaryFilter::make('is_super_admin')->label('Super admin'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
