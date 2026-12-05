<?php

namespace Tests\Feature;

use App\Enums\ActivityArea;
use App\Models\Association;
use App\Models\Document;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_portal_pages_render(): void
    {
        foreach (['/', '/il-progetto', '/le-associazioni', '/eventi', '/privacy'] as $url) {
            $this->get($url)->assertOk()->assertSee('Diventa volontario');
        }
    }

    public function test_home_shows_upcoming_events_from_the_whole_network(): void
    {
        $auser = Association::factory()->create(['name' => 'Auser']);
        $unitalsi = Association::factory()->create(['name' => 'Unitalsi']);
        $hidden = Association::factory()->unpublished()->create();

        Post::factory()->for($auser)->event(now()->addDays(3))->create(['title' => 'Pranzo sociale']);
        Post::factory()->for($unitalsi)->event(now()->addDays(5))->create(['title' => 'Pellegrinaggio']);
        Post::factory()->for($unitalsi)->event(now()->addDays(5))->draft()->create(['title' => 'Bozza nascosta']);
        Post::factory()->for($hidden)->event(now()->addDays(5))->create(['title' => 'Di associazione non pubblicata']);

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['Prossimi eventi', 'Pranzo sociale', 'Pellegrinaggio'])
            ->assertDontSee('Bozza nascosta')
            ->assertDontSee('Di associazione non pubblicata');
    }

    public function test_home_falls_back_to_latest_news_without_upcoming_events(): void
    {
        Post::factory()->create(['title' => 'Assemblea dei soci']);

        $this->get('/')->assertOk()->assertSee('Dalla rete')->assertSee('Assemblea dei soci');
    }

    public function test_directory_lists_only_visible_associations_and_filters_by_area(): void
    {
        $withContent = Association::factory()->create(['name' => 'Misericordia', 'activity_area' => ActivityArea::Sanitario]);
        Post::factory()->for($withContent)->create();
        Association::factory()->create(['name' => 'Pro Loco', 'activity_area' => ActivityArea::Cultura, 'always_visible' => true]);
        Association::factory()->create(['name' => 'Senza contenuti']);

        $this->get('/le-associazioni')
            ->assertOk()
            ->assertSee('Misericordia')
            ->assertSee('Pro Loco')
            ->assertDontSee('Senza contenuti');

        $this->get('/le-associazioni?ambito=cultura')
            ->assertOk()
            ->assertSee('Pro Loco')
            ->assertDontSee('Misericordia');
    }

    public function test_network_events_page_searches_and_filters_by_association(): void
    {
        $auser = Association::factory()->create(['slug' => 'auser']);
        Post::factory()->for($auser)->create(['title' => 'Corso di informatica']);
        Post::factory()->create(['title' => 'Raccolta alimentare']);

        $this->get('/eventi')->assertSee('Corso di informatica')->assertSee('Raccolta alimentare');
        $this->get('/eventi?q=informatica')->assertSee('Corso di informatica')->assertDontSee('Raccolta alimentare');
        $this->get('/eventi?associazione=auser')->assertSee('Corso di informatica')->assertDontSee('Raccolta alimentare');
    }

    public function test_mini_site_pages_render(): void
    {
        $association = Association::factory()->create(['slug' => 'auser', 'name' => 'Auser', 'about' => '<p>Chi siamo davvero</p>']);
        Post::factory()->for($association)->event()->create();
        Document::factory()->for($association)->create(['title' => 'Statuto']);

        $this->get('/auser')->assertOk()->assertSee('Auser');
        $this->get('/auser/chi-siamo')->assertOk()->assertSee('Chi siamo davvero');
        $this->get('/auser/eventi')->assertOk();
        $this->get('/auser/galleria')->assertOk();
        $this->get('/auser/documenti')->assertOk()->assertSee('Statuto');
        $this->get('/auser/contatti')->assertOk()->assertSee('Contatta Auser');
    }

    public function test_unpublished_or_unknown_association_is_not_found(): void
    {
        Association::factory()->unpublished()->create(['slug' => 'nascosta']);

        $this->get('/nascosta')->assertNotFound();
        $this->get('/nascosta/eventi')->assertNotFound();
        $this->get('/inesistente')->assertNotFound();
    }

    public function test_reserved_slugs_are_not_captured_by_mini_site_routes(): void
    {
        $this->get('/admin')->assertRedirect();
        $this->get('/gestione')->assertRedirect();
    }

    public function test_slug_resolves_to_article_or_free_page(): void
    {
        $association = Association::factory()->create(['slug' => 'cav']);
        Post::factory()->for($association)->create(['slug' => 'nasce-la-biblioteca', 'title' => 'Nasce la biblioteca']);
        Page::factory()->for($association)->create(['slug' => 'regolamento', 'title' => 'Regolamento della biblioteca']);
        Post::factory()->for($association)->draft()->create(['slug' => 'in-bozza']);
        Page::factory()->for($association)->draft()->create(['slug' => 'pagina-in-bozza']);

        $this->get('/cav/nasce-la-biblioteca')->assertOk()->assertSee('Nasce la biblioteca');
        $this->get('/cav/regolamento')->assertOk()->assertSee('Regolamento della biblioteca');
        $this->get('/cav/in-bozza')->assertNotFound();
        $this->get('/cav/pagina-in-bozza')->assertNotFound();
    }

    public function test_content_of_another_association_is_not_reachable(): void
    {
        Association::factory()->create(['slug' => 'auser']);
        Post::factory()->create(['slug' => 'di-un-altra']);

        $this->get('/auser/di-un-altra')->assertNotFound();
    }

    public function test_event_page_shows_when_and_where(): void
    {
        $association = Association::factory()->create(['slug' => 'auser']);
        Post::factory()->for($association)->event(now()->addWeek()->setTime(18, 30))->create([
            'slug' => 'festa',
            'event_location' => 'Chiostro di San Domenico',
        ]);

        $this->get('/auser/festa')->assertOk()->assertSee('Quando')->assertSee('ore 18:30')->assertSee('Chiostro di San Domenico');
    }

    public function test_rich_text_is_sanitized(): void
    {
        Association::factory()->create([
            'slug' => 'auser',
            'about' => '<p onclick="rubaDati()">Ciao</p><script>alert("x")</script><a href="javascript:alert(1)">link</a>',
        ]);

        $this->get('/auser/chi-siamo')
            ->assertOk()
            ->assertSee('Ciao')
            ->assertDontSee('rubaDati', escape: false)
            ->assertDontSee('<script>alert', escape: false)
            ->assertDontSee('javascript:', escape: false);
    }

    public function test_menu_hides_empty_sections_and_lists_free_pages(): void
    {
        $association = Association::factory()->create(['slug' => 'auser', 'about' => null]);
        Page::factory()->for($association)->create(['title' => 'Il nostro orto', 'slug' => 'orto']);
        Page::factory()->for($association)->create(['title' => 'Fuori menu', 'slug' => 'fuori', 'show_in_menu' => false]);

        $this->get('/auser')
            ->assertOk()
            ->assertSee('Il nostro orto')
            ->assertDontSee('Fuori menu')
            ->assertDontSee('href="'.url('auser/documenti').'"', escape: false)
            ->assertDontSee('href="'.url('auser/galleria').'"', escape: false)
            ->assertSee('href="'.url('auser/contatti').'"', escape: false);
    }

    public function test_old_wordpress_category_urls_redirect(): void
    {
        Association::factory()->create(['slug' => 'auser']);

        $this->get('/category/eventi')->assertRedirect('/eventi')->assertStatus(301);
        $this->get('/auser/category/eventi')->assertRedirect(url('auser/eventi'))->assertStatus(301);
    }
}
