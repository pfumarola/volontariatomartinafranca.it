<?php

namespace Tests\Feature;

use App\Filament\Admin\Pages\TestiDelPortale;
use App\Filament\Admin\Resources\PortalPages\Pages\EditPortalPage;
use App\Filament\Admin\Resources\PortalPages\Pages\ListPortalPages;
use App\Mail\ContactRequestReceived;
use App\Models\Association;
use App\Models\PortalPage;
use App\Models\PortalSetting;
use App\Models\User;
use App\Support\TestiPortale;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TestiPortaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_portal_shows_the_default_texts(): void
    {
        Association::factory()->count(2)->create(['is_published' => true]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Il volontariato a Martina Franca')
            ->assertSee('2 associazioni in rete')
            ->assertSee('<span data-forte>comune</span>', false);
    }

    public function test_super_admin_edits_the_portal_texts(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());
        Filament::setCurrentPanel('admin');

        Livewire::test(TestiDelPortale::class)
            ->assertSet('data.home.titolo', 'Il volontariato a Martina Franca')
            ->set('data.home.titolo', 'Dai una mano a Martina')
            ->set('data.home.progetto_frase', 'Un sito *insieme* per tutti')
            ->set('data.cav.telefono', '080 123 4567')
            ->set('data.menu.eventi', 'Agenda')
            ->call('save')
            ->assertHasNoFormErrors();

        // Solo i testi cambiati finiscono nel database.
        $this->assertSame(4, PortalSetting::query()->count());

        $this->get('/')
            ->assertOk()
            ->assertSee('Dai una mano a Martina')
            ->assertDontSee('Il volontariato a Martina Franca')
            ->assertSee('<span data-forte>insieme</span>', false)
            ->assertSee('080 123 4567')
            ->assertSee('Agenda');
    }

    public function test_an_emptied_text_goes_back_to_the_default(): void
    {
        TestiPortale::salva(['home.titolo' => 'Titolo nuovo']);
        $this->assertSame('Titolo nuovo', TestiPortale::testo('home.titolo'));

        TestiPortale::salva(['home.titolo' => '']);

        $this->assertSame('Il volontariato a Martina Franca', TestiPortale::testo('home.titolo'));
        $this->assertSame(0, PortalSetting::query()->count());
    }

    public function test_links_and_emphasis_are_rendered_safely(): void
    {
        TestiPortale::salva(['volontario.aiuto' => 'Scrivi a <b>noi</b> e [guarda qui](/associazioni) o [non qui](javascript:alert(1)) *ora*']);

        $html = (string) TestiPortale::html('volontario.aiuto');

        $this->assertStringContainsString('&lt;b&gt;noi&lt;/b&gt;', $html);
        $this->assertStringContainsString('<a href="/associazioni" class="link">guarda qui</a>', $html);
        $this->assertStringNotContainsString('javascript', $html);
        $this->assertStringContainsString('<strong>ora</strong>', $html);
    }

    public function test_placeholders_follow_the_cav_name(): void
    {
        TestiPortale::salva(['cav.nome' => 'Casa del Volontariato']);

        $this->get('/iscrivi-la-tua-associazione')->assertSee('il Casa del Volontariato ti ricontatterà', false);
    }

    public function test_the_cav_email_from_the_panel_receives_the_requests(): void
    {
        Mail::fake();
        TestiPortale::salva(['cav.email' => 'nuova@example.test']);

        $this->post('/iscriviti-ad-una-associazione', [
            'name' => 'Anna Verdi',
            'email' => 'anna@example.test',
            'phone' => '333 1234567',
            'privacy' => '1',
        ])->assertRedirect();

        Mail::assertQueued(ContactRequestReceived::class, fn (ContactRequestReceived $mail): bool => $mail->hasTo('nuova@example.test'));
    }

    public function test_super_admin_edits_the_project_page(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());
        Filament::setCurrentPanel('admin');

        $page = PortalPage::findBySlug('il-progetto');
        $this->assertNotNull($page);

        Livewire::test(ListPortalPages::class)->assertCanSeeTableRecords([$page]);

        Livewire::test(EditPortalPage::class, ['record' => $page->getRouteKey()])
            ->fillForm(['body' => '<p>La nostra storia comincia nel 2018.</p>'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/il-progetto')->assertOk()->assertSee('La nostra storia comincia nel 2018.');
    }

    public function test_super_admin_replaces_the_logo(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->superAdmin()->create());
        Filament::setCurrentPanel('admin');

        $this->get('/')->assertSee('<circle', false);

        Livewire::test(TestiDelPortale::class)
            ->assertSet('data.logo_nome', true)
            ->fillForm(['logo' => UploadedFile::fake()->image('logo.png', 400, 120), 'logo_nome' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $percorso = PortalSetting::query()->find('logo')->value;
        Storage::disk('public')->assertExists($percorso);

        $this->get('/')
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($percorso))
            ->assertSee('alt="Volontariato in rete"', false)
            ->assertDontSee('<circle', false);

        // Rimosso il logo, torna il marchio e il file sparisce dal disco.
        TestiPortale::salva(['logo' => null]);
        Storage::disk('public')->assertMissing($percorso);
        $this->get('/')->assertSee('<circle', false);
    }

    public function test_editors_cannot_open_the_texts_page(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/testi-del-portale')->assertForbidden();
    }
}
