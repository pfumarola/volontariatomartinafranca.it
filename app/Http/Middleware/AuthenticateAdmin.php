<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\PannelloUtente;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Accesso al pannello CAV (/admin). Resta riservato ai super admin, ma un
 * editor che ci arriva (dal vecchio link, dal login di /admin...) viene
 * portato al pannello della sua associazione invece di vedere un 403.
 */
class AuthenticateAdmin extends Authenticate
{
    protected function authenticate($request, array $guards): void
    {
        $user = Filament::auth()->user();

        if ($user instanceof User && ! $user->isSuperAdmin()) {
            $url = PannelloUtente::url($user);

            if ($url !== null) {
                throw new HttpResponseException(redirect()->to($url));
            }
        }

        parent::authenticate($request, $guards);
    }
}
