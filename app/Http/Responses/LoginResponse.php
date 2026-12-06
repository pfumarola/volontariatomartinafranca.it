<?php

namespace App\Http\Responses;

use App\Models\User;
use App\Support\PannelloUtente;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

/**
 * Dopo il login, da qualunque pannello si entri, ognuno va dove può lavorare:
 * il super admin al pannello CAV, gli editor alla propria associazione.
 *
 * Se prima del login l'utente aveva chiesto una pagina dell'area riservata
 * (per esempio /gestione/misericordia/posts), ci torna, purché possa aprirla:
 * un editor arrivato da /admin non finisce sul pannello CAV.
 */
class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): RedirectResponse|Redirector
    {
        /** @var User $user */
        $user = auth()->user();

        $intended = session()->pull('url.intended');

        if (is_string($intended) && PannelloUtente::puoAprire($user, $intended)) {
            return redirect()->to($intended);
        }

        return redirect()->to(PannelloUtente::url($user) ?? url('/'));
    }
}
