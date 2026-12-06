<?php

namespace App\Filament\Admin\Resources\PortalPages\Pages;

use App\Filament\Admin\Resources\PortalPages\PortalPageResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditPortalPage extends EditRecord
{
    protected static string $resource = PortalPageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('vedi')
                ->label('Vedi la pagina')
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->url(fn (): ?string => PortalPageResource::publicUrl($this->getRecord()), shouldOpenInNewTab: true)
                ->visible(fn (): bool => PortalPageResource::publicUrl($this->getRecord()) !== null),
        ];
    }
}
