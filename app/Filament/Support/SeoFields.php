<?php

namespace App\Filament\Support;

use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Str;

/**
 * Sezione "SEO e condivisione" per i contenuti con un indirizzo pubblico
 * (vedi App\Models\Concerns\HasSeo e App\Support\Seo). Tutti i campi sono
 * facoltativi: se restano vuoti il sito usa titolo, riassunto e immagine
 * del contenuto, poi i valori globali di Testi del portale → SEO e social.
 */
class SeoFields
{
    /**
     * @param  string|Closure  $directory  cartella del disco public per l'immagine social
     * @param  string  $scope  di cosa si parla nei suggerimenti ("questo articolo", "questa pagina", "questo mini sito")
     */
    public static function section(string|Closure $directory, string $scope = 'questa pagina'): Section
    {
        return Section::make('SEO e condivisione')
            ->description("Come {$scope} compare su Google e quando il link viene condiviso. Tutto facoltativo: se lasci vuoto il sito usa titolo, testo e immagine.")
            ->icon('heroicon-o-magnifying-glass')
            ->collapsible()
            ->collapsed()
            ->columnSpanFull()
            ->schema([
                TextInput::make('seo_title')
                    ->label('Titolo per Google')
                    ->maxLength(255)
                    ->live(debounce: 600)
                    ->hint(fn (?string $state): string => static::counter($state, 60))
                    ->helperText('Sostituisce il titolo nella scheda del browser e nei risultati di ricerca. Meglio tra 50 e 60 caratteri, con le parole che le persone cercano (es. "Donazione del sangue a Martina Franca").'),
                Textarea::make('seo_description')
                    ->label('Descrizione per Google')
                    ->rows(3)
                    ->maxLength(320)
                    ->live(debounce: 600)
                    ->hint(fn (?string $state): string => static::counter($state, 160))
                    ->helperText('Il testo sotto il titolo nei risultati e nelle anteprime social. Meglio tra 120 e 160 caratteri. Vuota = l\'inizio del testo.'),
                TagsInput::make('seo_keywords')
                    ->label('Parole chiave')
                    ->separator(',')
                    ->splitKeys(['Enter', ','])
                    ->placeholder('Aggiungi e premi Invio')
                    ->helperText('Parole o frasi che descrivono '.$scope.', per esempio "raccolta alimentare". Google dà loro poco peso: conta di più usarle nel titolo e nel testo.'),
                FileUpload::make('seo_image')
                    ->label('Immagine per le condivisioni')
                    ->disk('public')
                    ->visibility('public')
                    ->directory($directory)
                    ->image()
                    ->imageEditor()
                    ->imageEditorAspectRatios(['1.91:1'])
                    ->maxSize(4 * 1024)
                    ->helperText('Compare quando il link viene condiviso su WhatsApp, Facebook o X. 1200 × 630 pixel. Vuota = l\'immagine principale.'),
                Toggle::make('noindex')
                    ->label('Nascondi dai motori di ricerca')
                    ->helperText(Str::ucfirst($scope).' resta raggiungibile da chi ha il link, ma non compare nei risultati di Google né nella mappa del sito.'),
            ]);
    }

    protected static function counter(?string $state, int $ideal): string
    {
        $length = Str::length(trim((string) $state));

        return $length === 0 ? "ideale fino a {$ideal}" : "{$length}/{$ideal}";
    }
}
