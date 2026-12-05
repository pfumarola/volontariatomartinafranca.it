<?php

namespace App\Filament\Admin\Resources\Associations\Pages;

use App\Filament\Admin\Resources\Associations\AssociationResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAssociation extends CreateRecord
{
    protected static string $resource = AssociationResource::class;
}
