<?php

namespace App\Http\Controllers\Filament;

use App\Support\PannelloUtente;
use Filament\Facades\Filament;
use Filament\Http\Controllers\RedirectToTenantController as BaseController;
use Illuminate\Http\RedirectResponse;

/**
 * /gestione senza associazione: chi ne gestisce una sola ci entra subito,
 * chi ne gestisce più di una sceglie quale aprire.
 */
class RedirectToTenantController extends BaseController
{
    public function __invoke(): RedirectResponse
    {
        $panel = Filament::getCurrentOrDefaultPanel();
        $user = Filament::auth()->user();

        if ($panel->getId() === 'associazione' && $user && $user->getTenants($panel)->count() > 1) {
            return redirect()->to(PannelloUtente::sceltaUrl());
        }

        return parent::__invoke();
    }
}
