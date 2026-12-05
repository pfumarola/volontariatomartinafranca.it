<?php

namespace App\Filament\Associazione\Resources\ContactRequests\Pages;

use App\Filament\Associazione\Resources\ContactRequests\ContactRequestResource;
use Filament\Resources\Pages\ListRecords;

class ListContactRequests extends ListRecords
{
    protected static string $resource = ContactRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
