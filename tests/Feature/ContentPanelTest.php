<?php

namespace Tests\Feature;

use App\Enums\PostType;
use App\Enums\PublicationStatus;
use App\Filament\Associazione\Resources\Pages\Pages\CreatePage;
use App\Filament\Associazione\Resources\Posts\Pages\CreatePost;
use App\Filament\Associazione\Resources\Posts\Pages\EditPost;
use App\Models\Association;
use App\Models\ContactRequest;
use App\Models\Document;
use App\Models\Gallery;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use App\Support\CurrentAssociation;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ContentPanelTest extends TestCase
{
    use RefreshDatabase;

    protected Association $association;

    protected User $editor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->association = Association::factory()->create(['slug' => 'misericordia']);
        $this->editor = User::factory()->editorOf($this->association)->create();
    }

    protected function enterPanel(): void
    {
        $this->actingAs($this->editor);
        Filament::setCurrentPanel('associazione');
        Filament::setTenant($this->association);
        app(CurrentAssociation::class)->set($this->association);
    }

    public function test_editor_can_open_every_content_page(): void
    {
        $post = Post::factory()->for($this->association)->create();
        $page = Page::factory()->for($this->association)->create();
        $document = Document::factory()->for($this->association)->create();
        $gallery = Gallery::factory()->for($this->association)->create();
        $request = ContactRequest::factory()->volunteer()->for($this->association)->create();

        $this->actingAs($this->editor);

        foreach (['articoli', 'pagine', 'documenti', 'album', 'richieste'] as $section) {
            $this->get("/gestione/misericordia/{$section}")->assertOk();
        }

        foreach (['articoli', 'pagine', 'documenti', 'album'] as $section) {
            $this->get("/gestione/misericordia/{$section}/create")->assertOk();
        }

        $this->get("/gestione/misericordia/articoli/{$post->id}/edit")->assertOk();
        $this->get("/gestione/misericordia/pagine/{$page->id}/edit")->assertOk();
        $this->get("/gestione/misericordia/documenti/{$document->id}/edit")->assertOk();
        $this->get("/gestione/misericordia/album/{$gallery->id}/edit")->assertOk();
        $this->get("/gestione/misericordia/richieste/{$request->id}/edit")->assertOk();
        $this->get('/gestione/misericordia/richieste/create')->assertNotFound();
    }

    public function test_editor_cannot_open_content_of_another_association(): void
    {
        $other = Association::factory()->create();
        $post = Post::factory()->for($other)->create();
        $request = ContactRequest::factory()->volunteer()->for($other)->create();

        $this->actingAs($this->editor);

        $this->get("/gestione/misericordia/articoli/{$post->id}/edit")->assertNotFound();
        $this->get("/gestione/misericordia/richieste/{$request->id}/edit")->assertNotFound();
    }

    public function test_lists_show_only_own_records(): void
    {
        Post::factory()->for($this->association)->create(['title' => 'Assemblea dei soci']);
        Post::factory()->for(Association::factory())->create(['title' => 'Notizia di altri']);

        $this->actingAs($this->editor)
            ->get('/gestione/misericordia/articoli')
            ->assertSee('Assemblea dei soci')
            ->assertDontSee('Notizia di altri');
    }

    public function test_editor_can_create_an_event(): void
    {
        $this->enterPanel();

        Livewire::test(CreatePost::class)
            ->fillForm([
                'type' => PostType::Event->value,
                'title' => 'Giornata della donazione',
                'slug' => 'giornata-della-donazione',
                'status' => PublicationStatus::Published->value,
                'event_starts_at' => '2027-03-14 09:30',
                'event_location' => 'Piazza XX Settembre',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $post = Post::withoutAssociationScope()->sole();

        $this->assertSame($this->association->id, $post->association_id);
        $this->assertTrue($post->isEvent());
        $this->assertSame('2027-03-14 09:30', $post->event_starts_at->format('Y-m-d H:i'));
        $this->assertNotNull($post->published_at, 'Pubblicando senza data, la data è adesso.');
    }

    public function test_event_requires_date_and_place(): void
    {
        $this->enterPanel();

        Livewire::test(CreatePost::class)
            ->fillForm([
                'type' => PostType::Event->value,
                'title' => 'Evento senza data',
                'slug' => 'evento-senza-data',
                'status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['event_starts_at' => 'required', 'event_location' => 'required']);
    }

    public function test_news_does_not_keep_event_fields(): void
    {
        $this->enterPanel();
        $post = Post::factory()->for($this->association)->event()->create();

        Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
            ->fillForm(['type' => PostType::News->value])
            ->call('save')
            ->assertHasNoFormErrors();

        $post->refresh();
        $this->assertNull($post->event_starts_at);
        $this->assertNull($post->event_location);
    }

    public function test_slug_is_unique_across_posts_and_pages_and_not_reserved(): void
    {
        $this->enterPanel();
        Post::factory()->for($this->association)->create(['slug' => 'biblioteca']);

        Livewire::test(CreatePage::class)
            ->fillForm(['title' => 'Biblioteca', 'slug' => 'biblioteca', 'status' => PublicationStatus::Draft->value])
            ->call('create')
            ->assertHasFormErrors(['slug']);

        Livewire::test(CreatePage::class)
            ->fillForm(['title' => 'Contatti', 'slug' => 'contatti', 'status' => PublicationStatus::Draft->value])
            ->call('create')
            ->assertHasFormErrors(['slug']);

        // Lo stesso slug in un'altra associazione va bene.
        Page::factory()->for(Association::factory())->create(['slug' => 'regolamento']);

        Livewire::test(CreatePage::class)
            ->fillForm(['title' => 'Regolamento', 'slug' => 'regolamento', 'status' => PublicationStatus::Draft->value])
            ->call('create')
            ->assertHasNoFormErrors();
    }

    public function test_slug_is_suggested_from_the_title_avoiding_taken_ones(): void
    {
        $this->enterPanel();
        Page::factory()->for($this->association)->create(['slug' => 'premio-generosita']);

        Livewire::test(CreatePost::class)
            ->fillForm(['title' => 'Premio Generosità'])
            ->assertSchemaStateSet(['slug' => 'premio-generosita-2']);
    }

    public function test_super_admin_sees_all_requests_in_admin_panel(): void
    {
        ContactRequest::factory()->volunteer()->for($this->association)->create(['name' => 'Mario Rossi']);
        ContactRequest::factory()->create(['name' => 'Lucia Bianchi', 'type' => 'iscrizione-associazione', 'association_name' => 'Nuova ODV']);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/admin/richieste')
            ->assertOk()
            ->assertSee('Mario Rossi')
            ->assertSee('Lucia Bianchi');

        $this->actingAs($this->editor)
            ->get('/gestione/misericordia/richieste')
            ->assertSee('Mario Rossi')
            ->assertDontSee('Lucia Bianchi');
    }
}
