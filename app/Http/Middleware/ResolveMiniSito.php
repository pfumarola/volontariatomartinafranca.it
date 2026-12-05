<?php

namespace App\Http\Middleware;

use App\Models\Association;
use App\Support\CurrentAssociation;
use App\Support\MiniSitoMenu;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pagine pubbliche di un mini sito (/{associazione}/...): l'associazione
 * deve essere pubblicata, diventa quella "corrente" per gli scope dei
 * contenuti e viene condivisa con le viste insieme al menu.
 */
class ResolveMiniSito
{
    public function __construct(protected CurrentAssociation $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        $association = $request->route('association');

        abort_unless($association instanceof Association && $association->is_published, 404);

        $this->current->set($association);

        View::share('association', $association);
        View::share('menuAssociazione', MiniSitoMenu::for($association));

        return $next($request);
    }
}
