<?php

namespace App\Filament\Admin\Resources\Associations\Pages;

use App\Filament\Admin\Resources\Associations\AssociationResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAssociation extends EditRecord
{
    protected static string $resource = AssociationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
