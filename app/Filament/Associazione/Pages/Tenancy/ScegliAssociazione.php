<?php

namespace App\Filament\Associazione\Pages\Tenancy;

use App\Models\Association;
use Filament\Facades\Filament;
use Filament\Pages\SimplePage;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;

/**
 * /gestione/scegli-associazione: per chi gestisce più associazioni,
 * l'elenco da cui scegliere quale pannello aprire.
 */
class ScegliAssociazione extends SimplePage
{
    protected string $view = 'filament.associazione.scegli-associazione';

    public function getTitle(): string|Htmlable
    {
        return 'Scegli l\'associazione';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Gestisci più di un\'associazione: scegli quale aprire. Potrai cambiarla dal menu in alto a sinistra.';
    }

    /**
     * @return Collection<int, array{nome: string, url: string}>
     */
    public function getAssociazioni(): Collection
    {
        $panel = Filament::getCurrentOrDefaultPanel();

        return Filament::auth()->user()
            ->getTenants($panel)
            ->map(fn (Association $association): array => [
                'nome' => $association->name,
                'url' => $panel->getUrl($association),
            ]);
    }
}
