<?php

namespace Tests\Feature;

use App\Enums\PostType;
use App\Enums\PublicationStatus;
use App\Filament\Admin\Pages\TestiDelPortale;
use App\Filament\Associazione\Pages\Tenancy\EditAssociationProfile;
use App\Filament\Associazione\Resources\Posts\Pages\CreatePost;
use App\Models\Association;
use App\Models\Page;
use App\Models\PortalPage;
use App\Models\Post;
use App\Models\User;
use App\Support\CurrentAssociation;
use App\Support\TestiPortale;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_has_meta_tags_and_structured_data(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<title>Volontariato in rete · Associazioni di volontariato a Martina Franca</title>', false)
            ->assertSee('<meta name="robots" content="index, follow', false)
            ->assertSee('<meta name="keywords" content="volontariato, Martina Franca', false)
            ->assertSee('<link rel="canonical" href="'.url('/').'">', false)
            ->assertSee('hreflang="it"', false)
            ->assertSee('<meta name="twitter:card"', false)
            ->assertSee('"@type":"WebSite"', false)
            ->assertSee('"@type":"NGO"', false);
    }

    public function test_global_seo_settings_change_every_page(): void
    {
        TestiPortale::salva([
            'seo.titolo' => 'Volontari a Martina Franca',
            'seo.parole_chiave' => 'solidarietà, Valle d\'Itria',
            'seo.google' => 'codice-google-123',
            'seo.twitter' => 'cavmartina',
        ]);

        $this->get('/')
            ->assertSee('<title>Volontari a Martina Franca</title>', false)
            ->assertSee('content="solidarietà, Valle d&#039;Itria"', false)
            ->assertSee('<meta name="google-site-verification" content="codice-google-123">', false)
            ->assertSee('<meta name="twitter:site" content="@cavmartina">', false);
    }

    public function test_switching_off_indexing_hides_the_whole_site(): void
    {
        TestiPortale::salva(['seo.indicizza' => false]);

        $this->get('/')->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        $this->get('/robots.txt')->assertOk()->assertSee("Disallow: /\n", false)->assertDontSee('Sitemap:');
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('<loc>', false);
    }

    public function test_robots_txt_points_to_the_sitemap_and_blocks_the_panels(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Disallow: /admin')
            ->assertSee('Disallow: /gestione')
            ->assertSee('Sitemap: '.url('sitemap.xml'));
    }

    public function test_sitemap_lists_published_content_only(): void
    {
        $association = Association::factory()->create(['slug' => 'avis']);
        $empty = Association::factory()->create(['slug' => 'vuota']);
        $hidden = Association::factory()->create(['slug' => 'nascosta', 'noindex' => true]);

        Post::factory()->for($association)->create(['slug' => 'pubblicato']);
        Post::factory()->for($association)->draft()->create(['slug' => 'bozza']);
        Post::factory()->for($association)->create(['slug' => 'riservato', 'noindex' => true]);
        Post::factory()->for($hidden)->create(['slug' => 'di-nascosta']);
        Page::factory()->for($association)->create(['slug' => 'biblioteca', 'show_in_menu' => false]);
        PortalPage::findBySlug('privacy')->update(['noindex' => true]);

        $response = $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml, 'La sitemap deve essere XML valido.');

        $response
            ->assertSee('<loc>'.url('/').'</loc>', false)
            ->assertSee('<loc>'.url('il-progetto').'</loc>', false)
            ->assertDontSee('<loc>'.url('privacy').'</loc>', false)
            ->assertSee('<loc>'.url('avis').'</loc>', false)
            ->assertSee('<loc>'.url('avis/pubblicato').'</loc>', false)
            ->assertSee('<loc>'.url('avis/biblioteca').'</loc>', false)
            ->assertDontSee('avis/bozza')
            ->assertDontSee('avis/riservato')
            ->assertDontSee('<loc>'.url('vuota').'</loc>', false)
            ->assertDontSee('nascosta');
    }

    public function test_event_page_has_event_schema_and_breadcrumbs(): void
    {
        $association = Association::factory()->create(['slug' => 'avis', 'name' => 'Avis']);
        Post::factory()->for($association)->event(now()->addDays(5)->setTime(9, 30))->create([
            'title' => 'Giornata della donazione',
            'slug' => 'giornata',
            'event_address' => 'Piazza XX Settembre, Martina Franca',
        ]);

        $this->get('/avis/giornata')
            ->assertOk()
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('article:published_time', false)
            ->assertSee('"@type":"Event"', false)
            ->assertSee('"streetAddress":"Piazza XX Settembre"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('"name":"Avis"', false);
    }

    public function test_news_page_has_article_schema(): void
    {
        $association = Association::factory()->create(['slug' => 'avis']);
        Post::factory()->for($association)->create(['slug' => 'notizia']);

        $this->get('/avis/notizia')->assertOk()->assertSee('"@type":"NewsArticle"', false);
    }

    public function test_content_seo_fields_override_the_defaults(): void
    {
        $association = Association::factory()->create(['slug' => 'avis', 'name' => 'Avis', 'seo_keywords' => 'sangue']);
        Post::factory()->for($association)->create([
            'title' => 'Titolo normale',
            'slug' => 'notizia',
            'seo_title' => 'Dona il sangue a Martina Franca',
            'seo_description' => 'Come e dove donare il sangue in città.',
            'seo_keywords' => 'donazione, plasma',
            'noindex' => true,
        ]);

        $this->get('/avis/notizia')
            ->assertSee('<title>Dona il sangue a Martina Franca</title>', false)
            ->assertSee('<meta name="description" content="Come e dove donare il sangue in città.">', false)
            ->assertSee('content="donazione, plasma, sangue, volontariato', false)
            ->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    public function test_search_results_and_empty_mini_sites_are_not_indexed(): void
    {
        Association::factory()->create(['slug' => 'vuota']);

        $this->get('/eventi?q=pranzo')->assertSee('content="noindex, follow"', false);
        $this->get('/vuota')->assertOk()->assertSee('content="noindex, follow"', false);
    }

    public function test_paginated_archives_keep_the_page_in_the_canonical(): void
    {
        $this->get('/eventi?page=2&associazione=avis')
            ->assertSee('<link rel="canonical" href="'.url('eventi').'?page=2">', false);
    }

    public function test_editor_fills_the_seo_fields_of_a_post_and_of_the_mini_site(): void
    {
        $association = Association::factory()->create();
        $editor = User::factory()->editorOf($association)->create();

        $this->actingAs($editor);
        Filament::setCurrentPanel('associazione');
        Filament::setTenant($association);
        app(CurrentAssociation::class)->set($association);

        Livewire::test(CreatePost::class)
            ->fillForm([
                'type' => PostType::News->value,
                'title' => 'Raccolta alimentare',
                'slug' => 'raccolta-alimentare',
                'status' => PublicationStatus::Published->value,
                'seo_title' => 'Raccolta alimentare a Martina Franca',
                'seo_description' => 'Sabato davanti ai supermercati.',
                'seo_keywords' => ['raccolta alimentare', 'banco alimentare'],
                'noindex' => false,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $post = Post::withoutAssociationScope()->sole();
        $this->assertSame('Raccolta alimentare a Martina Franca', $post->seo_title);
        $this->assertSame('raccolta alimentare,banco alimentare', $post->seo_keywords);

        Livewire::test(EditAssociationProfile::class)
            ->fillForm(['seo_description' => 'Volontari per la protezione civile.', 'noindex' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($association->refresh()->noindex);
        $this->assertSame('Volontari per la protezione civile.', $association->seo_description);
    }

    public function test_super_admin_finds_the_global_seo_settings(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());
        Filament::setCurrentPanel('admin');

        Livewire::test(TestiDelPortale::class)
            ->assertSet('data.seo.indicizza', true)
            ->set('data.seo.parole_chiave', 'volontariato, Puglia')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('volontariato, Puglia', TestiPortale::testo('seo.parole_chiave'));
    }
}
