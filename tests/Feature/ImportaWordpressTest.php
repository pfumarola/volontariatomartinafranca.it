<?php

namespace Tests\Feature;

use App\Enums\PostType;
use App\Models\Association;
use App\Models\Document;
use App\Models\Gallery;
use App\Models\Page;
use App\Models\PortalPage;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Il comando di migrazione su un piccolo WordPress multisito finto
 * (SQLite in memoria) con un portale, un mini sito e il sito modello.
 */
class ImportaWordpressTest extends TestCase
{
    use RefreshDatabase;

    protected string $uploads;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');

        config(['database.connections.wordpress' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);

        $this->uploads = sys_get_temp_dir().'/wp-uploads-'.uniqid();
        File::ensureDirectoryExists($this->uploads.'/sites/2/2020/01');
        File::put($this->uploads.'/sites/2/2020/01/foto.jpg', 'jpg');
        File::put($this->uploads.'/sites/2/2020/01/logo.png', 'png');
        File::put($this->uploads.'/sites/2/2020/01/Statuto-AIDA.pdf', '%PDF');

        $this->creaWordpress();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->uploads);

        parent::tearDown();
    }

    public function test_imports_the_network_and_can_run_twice(): void
    {
        $this->artisan('migrazione:wordpress', ['--uploads' => $this->uploads])->assertSuccessful();

        $association = Association::query()->where('slug', 'aida')->sole();
        $this->assertSame('AIDA', $association->name);
        $this->assertSame('329/5341 363', $association->phone);
        $this->assertSame('aida@example.org', $association->email);
        $this->assertSame('Via Mottola, 1', $association->address);
        $this->assertStringContainsString('<h3>Chi siamo davvero</h3>', $association->about);
        $this->assertStringNotContainsString('vc_row', $association->about);
        $this->assertSame("associazioni/{$association->id}/wp/2020/01/logo.png", $association->logo);
        Storage::disk('public')->assertExists($association->logo);

        // Il sito modello non viene importato.
        $this->assertDatabaseMissing('associations', ['slug' => 'minisitoclone']);

        $post = Post::withoutAssociationScope()->sole();
        $this->assertSame(PostType::Event, $post->type);
        $this->assertSame('festa-21-novembre-2021', $post->slug);
        $this->assertSame('2021-11-21', $post->event_starts_at->toDateString());
        $this->assertSame(["associazioni/{$association->id}/wp/2020/01/foto.jpg"], $post->gallery);
        $this->assertStringContainsString('href="/aida/galleria"', $post->body);
        $this->assertStringContainsString('src="/storage/associazioni/'.$association->id.'/wp/2020/01/foto.jpg"', $post->body);

        $this->assertSame('Statuto AIDA', Document::withoutAssociationScope()->sole()->title);
        $this->assertSame(1, Gallery::withoutAssociationScope()->count());
        $this->assertSame('premio', Page::withoutAssociationScope()->sole()->slug);
        $this->assertStringContainsString('Informativa vera', PortalPage::findBySlug('privacy')->body);

        // Secondo giro: nessun duplicato.
        $this->artisan('migrazione:wordpress', ['--uploads' => $this->uploads])->assertSuccessful();

        $this->assertSame(1, Association::query()->count());
        $this->assertSame(1, Post::withoutAssociationScope()->count());
        $this->assertSame(1, Document::withoutAssociationScope()->count());
        $this->assertSame(1, Gallery::withoutAssociationScope()->count());
        $this->assertSame(1, Page::withoutAssociationScope()->count());
    }

    public function test_imports_accounts_and_keeps_wordpress_passwords(): void
    {
        $this->artisan('migrazione:wordpress', ['--uploads' => $this->uploads])->assertSuccessful();
        $this->artisan('migrazione:wordpress', ['--uploads' => $this->uploads])->assertSuccessful();

        $this->assertSame(2, User::query()->count());
        $this->assertDatabaseMissing('users', ['email' => 'clone@example.org']);

        $admin = User::query()->where('email', 'web@example.org')->sole();
        $this->assertTrue($admin->isSuperAdmin());

        $editor = User::query()->where('email', 'editor@example.org')->sole();
        $this->assertFalse($editor->isSuperAdmin());
        $this->assertSame(['aida'], $editor->associations()->pluck('slug')->all());
        $this->assertSame('Editor AIDA', $editor->name);

        // Password sbagliata: niente; quella di WordPress: dentro e ri-hash.
        $this->assertFalse(Auth::attempt(['email' => 'editor@example.org', 'password' => 'sbagliata']));
        $this->assertTrue(Auth::attempt(['email' => 'editor@example.org', 'password' => 'segreto-123']));

        $editor->refresh();
        $this->assertNull($editor->legacy_password);
        $this->assertTrue(Hash::check('segreto-123', $editor->password));

        $this->assertTrue(Auth::attempt(['email' => 'web@example.org', 'password' => 'vecchia-admin']));

        // Un nuovo giro non rimette la vecchia password a chi è già entrato.
        $this->artisan('migrazione:wordpress', ['--uploads' => $this->uploads])->assertSuccessful();
        $this->assertNull($editor->refresh()->legacy_password);
        $this->assertTrue(Hash::check('segreto-123', $editor->password));
    }

    public function test_old_addresses_redirect_to_the_new_ones(): void
    {
        $this->artisan('migrazione:wordpress', ['--uploads' => $this->uploads])->assertSuccessful();

        $id = Association::query()->where('slug', 'aida')->value('id');

        $this->get('/aida/homepage/')->assertRedirect('/aida')->assertStatus(301);
        $this->get('/aida/galleria/foto-festa/')->assertRedirect('/aida/galleria');
        $this->get('/aida/download/xyz123/')->assertRedirect('/aida/documenti');
        $this->get('/aida/biblioteca/premio/')->assertRedirect('/aida/premio');
        $this->get('/minisitoclone/chi-siamo/')->assertRedirect('/');
        $this->get('/aida/wp-content/uploads/sites/2/2020/01/Statuto-AIDA.pdf')->assertRedirect("/storage/associazioni/{$id}/wp/2020/01/Statuto-AIDA.pdf");
        $this->get('/aida/wp-content/uploads/sites/2/2020/01/foto-300x200.jpg')->assertRedirect("/storage/associazioni/{$id}/wp/2020/01/foto.jpg");

        $this->get('/aida/non-esiste')->assertNotFound();
        Storage::disk('local')->assertExists('migrazione/redirect.csv');
    }

    public function test_redirect_lookup_prefers_exact_then_longest_prefix(): void
    {
        Redirect::create(['from_path' => '/vecchio/*', 'to_path' => '/a']);
        Redirect::create(['from_path' => '/vecchio/sotto/*', 'to_path' => '/b']);
        Redirect::create(['from_path' => '/vecchio/sotto/pagina', 'to_path' => '/c']);

        $this->assertSame('/c', Redirect::lookup('/vecchio/sotto/pagina/')->to_path);
        $this->assertSame('/b', Redirect::lookup('/vecchio/sotto/altro')->to_path);
        $this->assertSame('/a', Redirect::lookup('/vecchio')->to_path);
        $this->assertNull(Redirect::lookup('/nuovo'));
    }

    public function test_fails_clearly_without_uploads_folder(): void
    {
        $this->artisan('migrazione:wordpress', ['--uploads' => '/non/esiste'])->assertFailed();
    }

    /** Righe con colonne diverse: una insert per riga. */
    protected function inserisci(string $tabella, array $righe): void
    {
        foreach ($righe as $riga) {
            DB::connection('wordpress')->table($tabella)->insert($riga);
        }
    }

    protected function creaWordpress(): void
    {
        $db = DB::connection('wordpress');
        $schema = Schema::connection('wordpress');

        $schema->create('wp_blogs', function (Blueprint $t) {
            $t->integer('blog_id');
            $t->string('path');
            $t->integer('deleted')->default(0);
        });

        $schema->create('wp_users', function (Blueprint $t) {
            $t->integer('ID');
            $t->string('user_login');
            $t->string('user_email');
            $t->string('user_pass');
            $t->string('display_name')->default('');
            $t->integer('user_status')->default(0);
        });
        $schema->create('wp_usermeta', fn (Blueprint $t) => [$t->integer('user_id'), $t->string('meta_key'), $t->longText('meta_value')]);
        $schema->create('wp_sitemeta', fn (Blueprint $t) => [$t->string('meta_key'), $t->longText('meta_value')]);

        foreach (['wp_', 'wp_2_', 'wp_3_'] as $p) {
            $schema->create("{$p}options", function (Blueprint $t) {
                $t->string('option_name');
                $t->longText('option_value');
            });
            $schema->create("{$p}posts", function (Blueprint $t) {
                $t->integer('ID');
                $t->string('post_type');
                $t->string('post_status')->default('publish');
                $t->string('post_name')->default('');
                $t->text('post_title')->default('');
                $t->longText('post_content')->default('');
                $t->text('post_excerpt')->default('');
                $t->string('post_mime_type')->default('');
                $t->string('guid')->default('');
                $t->dateTime('post_date')->default('2021-11-22 10:00:00');
                $t->dateTime('post_modified')->default('2021-11-22 10:00:00');
                $t->integer('post_parent')->default(0);
                $t->integer('menu_order')->default(0);
            });
            $schema->create("{$p}postmeta", function (Blueprint $t) {
                $t->increments('meta_id');
                $t->integer('post_id');
                $t->string('meta_key');
                $t->longText('meta_value');
            });
            $schema->create("{$p}terms", fn (Blueprint $t) => [$t->integer('term_id'), $t->string('name'), $t->string('slug')]);
            $schema->create("{$p}term_taxonomy", fn (Blueprint $t) => [$t->integer('term_taxonomy_id'), $t->integer('term_id'), $t->string('taxonomy')]);
            $schema->create("{$p}term_relationships", fn (Blueprint $t) => [$t->integer('object_id'), $t->integer('term_taxonomy_id')]);
        }

        $db->table('wp_blogs')->insert([
            ['blog_id' => 1, 'path' => '/'],
            ['blog_id' => 2, 'path' => '/aida/'],
            ['blog_id' => 3, 'path' => '/minisitoclone/'],
        ]);

        // Portale
        $db->table('wp_posts')->insert([
            ['ID' => 3, 'post_type' => 'page', 'post_name' => 'privacy', 'post_title' => 'Privacy', 'post_content' => '[vc_row][vc_column][vc_column_text]Informativa vera.[/vc_column_text][/vc_column][/vc_row]'],
        ]);

        // Mini sito AIDA
        $logo = 'https://volontariatomartinafranca.it/aida/wp-content/uploads/sites/2/2020/01/logo.png';
        $db->table('wp_2_options')->insert([
            ['option_name' => 'blogname', 'option_value' => 'AIDA'],
            ['option_name' => 'page_on_front', 'option_value' => '21'],
            ['option_name' => 'codevz_theme_options', 'option_value' => serialize(['logo' => $logo])],
        ]);

        $this->inserisci('wp_2_posts', [
            ['ID' => 21, 'post_type' => 'page', 'post_name' => 'homepage', 'post_title' => 'AIDA', 'post_content' => '[vc_row][vc_column][vc_column_text]Benvenuti nel sito di AIDA, associazione di Martina Franca.[/vc_column_text][vc_basic_grid post_type="post"][/vc_column][/vc_row]'],
            ['ID' => 43, 'post_type' => 'page', 'post_name' => 'chi-siamo', 'post_title' => 'Chi siamo', 'post_content' => '[vc_row][vc_column][vc_custom_heading text="Chi siamo davvero" font_container="tag:h3|text_align:left"][vc_column_text]L’associazione A.I.D.A. si occupa di integrazione dal 1998.

Secondo paragrafo.[/vc_column_text][/vc_column][/vc_row]'],
            ['ID' => 88, 'post_type' => 'page', 'post_name' => 'contatti', 'post_title' => 'Contatti', 'post_content' => '[vc_row][vc_column][vc_column_text]<strong>Sede:</strong> Via Mottola, 1
<strong>Tel.:</strong> 329/5341 363
<strong>E-mail:</strong> <a href="mailto:aida@example.org">aida@example.org</a>
<!--<strong>Sito ufficiale:</strong> <a href="#">www</a>-->[/vc_column_text][/vc_column][/vc_row]'],
            ['ID' => 303, 'post_type' => 'page', 'post_name' => 'documenti', 'post_title' => 'Documenti', 'post_content' => ''],
            ['ID' => 500, 'post_type' => 'page', 'post_name' => 'biblioteca', 'post_title' => 'Biblioteca', 'post_content' => 'x', 'post_status' => 'draft'],
            ['ID' => 501, 'post_type' => 'page', 'post_name' => 'premio', 'post_title' => 'Premio', 'post_content' => 'Testo del premio.', 'post_parent' => 500],
            ['ID' => 60, 'post_type' => 'post', 'post_name' => 'evento-1', 'post_title' => 'Evento-1', 'post_content' => 'bozza', 'post_status' => 'draft'],
            ['ID' => 459, 'post_type' => 'post', 'post_name' => 'festa-21-novembre-2021', 'post_title' => 'Festa 21 novembre 2021', 'post_content' => '<p style="text-align: justify">Bella festa.</p><img src="https://volontariatomartinafranca.it/aida/wp-content/uploads/sites/2/2020/01/foto-300x200.jpg" class="x">[vc_btn title="Foto" link="url:https%3A%2F%2Fvolontariatomartinafranca.it%2Faida%2Fgalleria%2Ffoto-festa%2F|title:Foto||"][vc_gallery images="301"]'],
            ['ID' => 470, 'post_type' => 'portfolio', 'post_name' => 'foto-festa', 'post_title' => 'Foto festa', 'post_content' => ''],
            ['ID' => 471, 'post_type' => 'portfolio', 'post_name' => 'archivio', 'post_title' => 'Archivio', 'post_content' => ''],
            ['ID' => 301, 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_name' => 'foto', 'post_title' => 'foto', 'post_mime_type' => 'image/jpeg'],
            ['ID' => 302, 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_name' => 'statuto', 'post_title' => 'Statuto AIDA', 'post_mime_type' => 'application/pdf'],
        ]);

        $this->inserisci('wp_2_postmeta', [
            ['post_id' => 301, 'meta_key' => '_wp_attached_file', 'meta_value' => '2020/01/foto.jpg'],
            ['post_id' => 302, 'meta_key' => '_wp_attached_file', 'meta_value' => '2020/01/Statuto-AIDA.pdf'],
            ['post_id' => 303, 'meta_key' => '_da_attachments', 'meta_value' => serialize([302 => ['file_id' => 302, 'file_date' => '2020-01-20 10:00:00', 'file_exclude' => false]])],
            ['post_id' => 470, 'meta_key' => 'codevz_page_meta', 'meta_value' => serialize(['gallery' => '301'])],
        ]);

        $db->table('wp_2_terms')->insert(['term_id' => 1, 'name' => 'Eventi', 'slug' => 'eventi']);
        $db->table('wp_2_term_taxonomy')->insert(['term_taxonomy_id' => 1, 'term_id' => 1, 'taxonomy' => 'category']);
        $db->table('wp_2_term_relationships')->insert(['object_id' => 459, 'term_taxonomy_id' => 1]);

        // Account: super admin, editor di AIDA, editor solo del sito modello.
        $this->inserisci('wp_users', [
            ['ID' => 1, 'user_login' => 'webmaster', 'user_email' => 'web@example.org', 'user_pass' => '$wp'.password_hash(base64_encode(hash_hmac('sha384', 'vecchia-admin', 'wp-sha384', true)), PASSWORD_BCRYPT)],
            ['ID' => 14, 'user_login' => 'editoraida', 'user_email' => 'Editor@Example.org', 'user_pass' => '$P$BabcdefghasI5XppCp8lRCKZrf1OWD.', 'display_name' => 'Editor AIDA'],
            ['ID' => 30, 'user_login' => 'editorclone', 'user_email' => 'clone@example.org', 'user_pass' => '$P$Bxxxxxxxx'],
        ]);
        $this->inserisci('wp_usermeta', [
            ['user_id' => 1, 'meta_key' => 'wp_capabilities', 'meta_value' => serialize(['administrator' => true])],
            ['user_id' => 14, 'meta_key' => 'wp_2_capabilities', 'meta_value' => serialize(['editor' => true])],
            ['user_id' => 30, 'meta_key' => 'wp_3_capabilities', 'meta_value' => serialize(['editor' => true])],
        ]);
        $db->table('wp_sitemeta')->insert(['meta_key' => 'site_admins', 'meta_value' => serialize(['webmaster'])]);

        // Sito modello (escluso)
        $db->table('wp_3_options')->insert(['option_name' => 'blogname', 'option_value' => 'Mini Sito Clone']);
    }
}
