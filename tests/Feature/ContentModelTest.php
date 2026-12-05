<?php

namespace Tests\Feature;

use App\Models\Association;
use App\Models\Document;
use App\Models\Gallery;
use App\Models\Page;
use App\Models\Post;
use App\Support\CurrentAssociation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContentModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_associations_without_published_content_are_hidden_from_directory(): void
    {
        $empty = Association::factory()->create(['name' => 'Vuota']);
        $onlyDrafts = Association::factory()->create(['name' => 'Solo bozze']);
        Post::factory()->for($onlyDrafts)->draft()->create();
        Page::factory()->for($onlyDrafts)->draft()->create();
        Document::factory()->for($onlyDrafts)->unpublished()->create();
        $scheduled = Association::factory()->create(['name' => 'Programmata']);
        Post::factory()->for($scheduled)->create(['published_at' => now()->addDay()]);

        $withPost = Association::factory()->create(['name' => 'Con articolo']);
        Post::factory()->for($withPost)->create();
        $withPage = Association::factory()->create(['name' => 'Con pagina']);
        Page::factory()->for($withPage)->create();
        $withDocument = Association::factory()->create(['name' => 'Con documento']);
        Document::factory()->for($withDocument)->create();
        $withGallery = Association::factory()->create(['name' => 'Con album']);
        Gallery::factory()->for($withGallery)->create();
        $forced = Association::factory()->create(['name' => 'Forzata', 'always_visible' => true]);
        $unpublished = Association::factory()->unpublished()->create(['name' => 'Non pubblicata']);
        Post::factory()->for($unpublished)->create();

        $visible = Association::query()->visibleInDirectory()->orderBy('name')->pluck('name')->all();

        $this->assertSame(['Con album', 'Con articolo', 'Con documento', 'Con pagina', 'Forzata'], $visible);
        $this->assertFalse($empty->isVisibleInDirectory());
        $this->assertTrue($withPost->isVisibleInDirectory());
    }

    public function test_directory_ignores_the_current_association(): void
    {
        $a = Association::factory()->create();
        $b = Association::factory()->create();
        Post::factory()->for($b)->create();

        app(CurrentAssociation::class)->set($a);

        $this->assertTrue($b->isVisibleInDirectory());
    }

    public function test_upcoming_and_past_events_use_the_event_date(): void
    {
        $association = Association::factory()->create();

        // Pubblicato oggi, ma l'evento era a gennaio: è passato.
        Post::factory()->for($association)->event(now()->subMonths(2))->create(['title' => 'Passato', 'published_at' => now()]);
        // Pubblicato mesi fa, ma l'evento è il mese prossimo: è futuro.
        Post::factory()->for($association)->event(now()->addMonth())->create(['title' => 'Futuro lontano', 'published_at' => now()->subMonths(3)]);
        Post::factory()->for($association)->event(now()->addDays(2))->create(['title' => 'Futuro vicino']);
        // Iniziato ieri, finisce domani: è ancora in corso.
        Post::factory()->for($association)->event(now()->subDay())->create(['title' => 'In corso', 'event_ends_at' => now()->addDay()]);
        Post::factory()->for($association)->create(['title' => 'Notizia']);

        $this->assertSame(['In corso', 'Futuro vicino', 'Futuro lontano'], Post::published()->upcoming()->pluck('title')->all());
        $this->assertSame(['Passato'], Post::published()->past()->pluck('title')->all());
    }

    public function test_document_size_and_type_are_read_from_the_file(): void
    {
        Storage::fake('public');
        $path = 'associazioni/1/documenti/statuto.pdf';
        Storage::disk('public')->put($path, '%PDF-1.4'.str_repeat('x', 120 * 1024 - 8));

        $document = Document::factory()->create(['file' => $path, 'original_name' => 'statuto.pdf']);

        $this->assertSame(120 * 1024, $document->size);
        $this->assertSame('PDF', $document->extension());
        $this->assertSame('120 KB', $document->humanSize());
    }

    public function test_replaced_and_deleted_files_are_removed_from_disk(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $disk->put('a.jpg', 'a');
        $disk->put('b.jpg', 'b');
        $disk->put('c.jpg', 'c');

        $gallery = Gallery::factory()->create(['images' => ['a.jpg', 'b.jpg']]);
        $gallery->update(['images' => ['b.jpg', 'c.jpg']]);

        $disk->assertMissing('a.jpg');
        $disk->assertExists('b.jpg');

        $gallery->delete();

        $disk->assertMissing('b.jpg');
        $disk->assertMissing('c.jpg');
    }
}
