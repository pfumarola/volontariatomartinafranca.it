<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Admin\Resources\PortalPages\PortalPageResource;
use App\Support\TestiPortale;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use UnitEnum;

/**
 * Testi e recapiti del sito principale (vedi App\Support\TestiPortale).
 *
 * @property-read Schema $form
 */
class TestiDelPortale extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLanguage;

    protected static string|UnitEnum|null $navigationGroup = 'Portale';

    protected static ?string $navigationLabel = 'Testi del portale';

    protected static ?string $title = 'Testi del portale';

    protected static ?string $slug = 'testi-del-portale';

    protected static ?int $navigationSort = 1;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function getSubheading(): ?string
    {
        return 'Logo, titoli, frasi, menu, piè di pagina e recapiti del sito principale. Svuota un campo per tornare al testo predefinito.';
    }

    public function mount(): void
    {
        $valori = collect(TestiPortale::campi())
            ->mapWithKeys(fn (array $campo, string $chiave): array => [$chiave => match ($campo['tipo'] ?? 'testo') {
                'immagine' => filled(TestiPortale::grezzo($chiave)) ? TestiPortale::grezzo($chiave) : null,
                'si-no' => TestiPortale::attivo($chiave),
                default => TestiPortale::grezzo($chiave),
            }])
            ->all();

        $this->form->fill(Arr::undot($valori));
    }

    public function form(Schema $schema): Schema
    {
        $tabs = collect(TestiPortale::sezioni())->map(function (array $sezione, string $nome): Tab {
            $componenti = collect($sezione['campi'])
                ->map(fn (array $campo, string $chiave): Field => $this->campo($chiave, $campo))
                ->values()
                ->all();

            if (isset($sezione['descrizione'])) {
                array_unshift($componenti, Text::make($sezione['descrizione'])->color('gray'));
            }

            return Tab::make($sezione['titolo'])->key('sezione-'.$nome)->schema($componenti);
        })->values()->all();

        return $schema
            ->components([
                Tabs::make('Sezioni')->tabs($tabs)->persistTabInQueryString(),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Salva')->submit('save')->keyBindings(['mod+s']),
                    ])->sticky()->key('form-actions'),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pagine')
                ->label('Testo di Progetto e Privacy')
                ->color('gray')
                ->url(PortalPageResource::getUrl()),
            Action::make('vedi')
                ->label('Vedi il sito')
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->url(route('home'), shouldOpenInNewTab: true),
        ];
    }

    public function save(): void
    {
        TestiPortale::salva(Arr::dot($this->form->getState()));

        // Ricarica i valori: i campi svuotati mostrano di nuovo il predefinito.
        $this->mount();

        Notification::make()->success()->title('Testi salvati')->send();
    }

    /**
     * @param  array{etichetta: string, tipo?: string, predefinito?: string, aiuto?: string}  $campo
     */
    protected function campo(string $chiave, array $campo): Field
    {
        $tipo = $campo['tipo'] ?? 'testo';

        $aiuto = $campo['aiuto'] ?? null;
        if ($tipo === 'ricco') {
            $aiuto = trim(($aiuto ? $aiuto.' ' : '').'Per un link scrivi [testo del link](/indirizzo).');
        }

        $field = match ($tipo) {
            'testo-lungo', 'ricco' => Textarea::make($chiave)->rows(2)->autosize()->maxLength(1000),
            'righe' => Textarea::make($chiave)->rows(3)->autosize()->maxLength(2000),
            'email' => TextInput::make($chiave)->email()->maxLength(255),
            'url' => TextInput::make($chiave)->url()->maxLength(255),
            'immagine' => FileUpload::make($chiave)
                ->image()
                ->acceptedFileTypes(['image/svg+xml', 'image/png', 'image/webp', 'image/jpeg'])
                ->maxSize(2048)
                ->disk('public')
                ->directory(TestiPortale::CARTELLA_IMMAGINI)
                ->visibility('public')
                ->imagePreviewHeight('80'),
            'si-no' => Toggle::make($chiave),
            default => TextInput::make($chiave)->maxLength(255),
        };

        return $field->label($campo['etichetta'])->helperText($aiuto);
    }
}
