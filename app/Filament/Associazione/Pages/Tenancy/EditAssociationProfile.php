<?php

namespace App\Filament\Associazione\Pages\Tenancy;

use App\Filament\Support\AssociationProfileFields;
use Filament\Pages\Tenancy\EditTenantProfile;
use Filament\Schemas\Schema;

/**
 * Scheda dell'associazione modificabile dai suoi editor.
 * Nome, slug e pubblicazione restano al CAV (pannello /admin).
 */
class EditAssociationProfile extends EditTenantProfile
{
    public static function getLabel(): string
    {
        return 'Scheda associazione';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                AssociationProfileFields::presentation(),
                AssociationProfileFields::contacts(),
                AssociationProfileFields::seo(),
            ]);
    }
}
