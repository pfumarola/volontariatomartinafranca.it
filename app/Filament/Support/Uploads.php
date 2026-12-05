<?php

namespace App\Filament\Support;

use App\Models\Association;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;

/**
 * Impostazioni comuni dei caricamenti: disco pubblico e una cartella per
 * associazione (associazioni/{id}/{cartella}), così i file di ognuna
 * restano separati e si possono spostare o cancellare insieme.
 */
class Uploads
{
    public static function directory(string $folder, ?Association $association = null): string
    {
        $association ??= Filament::getTenant();

        return $association instanceof Association
            ? "associazioni/{$association->getKey()}/{$folder}"
            : "portale/{$folder}";
    }

    public static function image(string $name, string $folder): FileUpload
    {
        return FileUpload::make($name)
            ->disk('public')
            ->visibility('public')
            ->directory(fn (): string => static::directory($folder))
            ->image()
            ->imageEditor()
            ->maxSize(8 * 1024)
            ->helperText('JPG, PNG o WebP, massimo 8 MB.');
    }

    public static function images(string $name, string $folder): FileUpload
    {
        return static::image($name, $folder)
            ->multiple()
            ->reorderable()
            ->appendFiles()
            ->panelLayout('grid')
            ->maxFiles(60)
            ->helperText('Fino a 60 foto, massimo 8 MB ciascuna. Trascinale per cambiare l\'ordine.');
    }
}
