<?php

namespace App\Http\Responses;

use App\Models\User;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

/**
 * Dopo il login, da qualunque pannello si entri, ognuno va dove può lavorare:
 * il super admin al pannello CAV, gli editor alla propria associazione.
 */
class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): RedirectResponse|Redirector
    {
        /** @var User|null $user */
        $user = auth()->user();

        $panel = $user?->isSuperAdmin()
            ? Filament::getPanel('admin')
            : Filament::getPanel('associazione');

        return redirect()->intended($panel->getUrl());
    }
}
