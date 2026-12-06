<?php

namespace App\Support;

use App\Models\User;
use Filament\Facades\Filament;

/**
 * Dove deve arrivare un utente quando entra nell'area riservata:
 * il super admin al pannello CAV, un editor alla sua associazione oppure,
 * se ne gestisce più di una, alla pagina in cui sceglie quale aprire.
 */
class PannelloUtente
{
    public static function url(User $user): ?string
    {
        if ($user->isSuperAdmin()) {
            return Filament::getPanel('admin')->getUrl();
        }

        $panel = Filament::getPanel('associazione');
        $associations = $user->getTenants($panel);

        return match ($associations->count()) {
            0 => null,
            1 => $panel->getUrl($associations->first()),
            default => static::sceltaUrl(),
        };
    }

    public static function sceltaUrl(): string
    {
        return route('filament.associazione.scegli-associazione');
    }

    /**
     * Se l'utente può aprire un indirizzo dell'area riservata. Serve a non
     * rimandarlo, dopo il login, al pannello CAV quando non è super admin.
     */
    public static function puoAprire(User $user, string $url): bool
    {
        $path = '/'.ltrim((string) parse_url($url, PHP_URL_PATH), '/');
        $admin = '/'.trim(Filament::getPanel('admin')->getPath(), '/');

        if ($path === $admin || str_starts_with($path, $admin.'/')) {
            return $user->isSuperAdmin();
        }

        return true;
    }
}
