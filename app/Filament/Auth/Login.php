<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Login condiviso dai due pannelli: chiunque abbia accesso ad almeno un
 * pannello può entrare da /admin/login o /gestione/login, e la
 * LoginResponse lo porta al pannello giusto.
 */
class Login extends BaseLogin
{
    protected function isUserAllowedToAccessPanel(Authenticatable $user): bool
    {
        if (! $user instanceof FilamentUser) {
            return true;
        }

        foreach (Filament::getPanels() as $panel) {
            if ($user->canAccessPanel($panel)) {
                return true;
            }
        }

        return false;
    }
}
