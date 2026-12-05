<?php

namespace App\Http\Middleware;

use App\Models\Association;
use App\Support\CurrentAssociation;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Nel pannello di gestione, rende l'associazione selezionata in Filament
 * l'associazione corrente dell'applicazione.
 */
class SetCurrentAssociationFromPanel
{
    public function __construct(protected CurrentAssociation $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        $tenant = Filament::getTenant();

        if ($tenant instanceof Association) {
            $this->current->set($tenant);
        }

        return $next($request);
    }
}
