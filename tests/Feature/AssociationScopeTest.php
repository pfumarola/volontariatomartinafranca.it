<?php

namespace Tests\Feature;

use App\Models\Association;
use App\Models\Concerns\BelongsToAssociation;
use App\Models\User;
use App\Support\CurrentAssociation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Verifica il meccanismo che useranno tutti i contenuti dei mini siti,
 * con un modello di prova creato solo per il test.
 */
class AssociationScopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('scoped_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('association_id')->constrained();
            $table->string('title');
        });
    }

    public function test_queries_are_limited_to_the_current_association(): void
    {
        [$a, $b] = Association::factory()->count(2)->create();

        ScopedItem::create(['association_id' => $a->id, 'title' => 'di A']);
        ScopedItem::create(['association_id' => $b->id, 'title' => 'di B']);

        $this->assertCount(2, ScopedItem::all(), 'Senza associazione corrente si vede tutto.');

        app(CurrentAssociation::class)->set($a);

        $this->assertSame(['di A'], ScopedItem::pluck('title')->all());
        $this->assertCount(2, ScopedItem::withoutAssociationScope()->get());
    }

    public function test_association_id_is_filled_on_create(): void
    {
        $association = Association::factory()->create();
        app(CurrentAssociation::class)->set($association);

        $item = ScopedItem::create(['title' => 'nuovo']);

        $this->assertSame($association->id, $item->association_id);
        $this->assertTrue($item->association->is($association));
    }

    public function test_panel_sets_the_current_association(): void
    {
        $association = Association::factory()->create(['slug' => 'ato']);
        $editor = User::factory()->editorOf($association)->create();

        $this->actingAs($editor)->get('/gestione/ato')->assertOk();

        $this->assertTrue(app(CurrentAssociation::class)->get()?->is($association));
    }
}

class ScopedItem extends Model
{
    use BelongsToAssociation;

    public $timestamps = false;

    protected $guarded = [];
}
