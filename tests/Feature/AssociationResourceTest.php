<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\Associations\Pages\CreateAssociation;
use App\Filament\Admin\Resources\Associations\Pages\EditAssociation;
use App\Filament\Associazione\Pages\Tenancy\EditAssociationProfile;
use App\Models\Association;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AssociationResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->superAdmin()->create());
        Filament::setCurrentPanel('admin');
    }

    public function test_super_admin_can_create_an_association(): void
    {
        Livewire::test(CreateAssociation::class)
            ->fillForm([
                'name' => 'Croce Verde',
                'slug' => 'croce-verde',
                'is_published' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('associations', [
            'name' => 'Croce Verde',
            'slug' => 'croce-verde',
            'is_published' => true,
        ]);
    }

    public function test_slug_is_generated_from_the_name(): void
    {
        Livewire::test(CreateAssociation::class)
            ->fillForm(['name' => 'Amici della Musica'])
            ->assertSchemaStateSet(['slug' => 'amici-della-musica']);
    }

    public function test_reserved_slugs_are_rejected(): void
    {
        foreach (['admin', 'gestione', 'eventi', 'le-associazioni'] as $slug) {
            Livewire::test(CreateAssociation::class)
                ->fillForm(['name' => 'Prova', 'slug' => $slug])
                ->call('create')
                ->assertHasFormErrors(['slug' => 'not_in']);
        }

        $this->assertDatabaseCount('associations', 0);
    }

    public function test_slug_must_be_unique_and_well_formed(): void
    {
        Association::factory()->create(['slug' => 'auser']);

        Livewire::test(CreateAssociation::class)
            ->fillForm(['name' => 'Auser bis', 'slug' => 'auser'])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'unique']);

        Livewire::test(CreateAssociation::class)
            ->fillForm(['name' => 'Prova', 'slug' => 'Con Spazi'])
            ->call('create')
            ->assertHasFormErrors(['slug']);
    }

    public function test_super_admin_can_edit_an_association(): void
    {
        $association = Association::factory()->create();

        Livewire::test(EditAssociation::class, ['record' => $association->getRouteKey()])
            ->fillForm(['name' => 'Nome nuovo', 'is_published' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Nome nuovo', $association->refresh()->name);
        $this->assertFalse($association->is_published);
    }

    public function test_editor_can_update_own_association_profile_but_not_name_or_slug(): void
    {
        $association = Association::factory()->create(['name' => 'Originale', 'slug' => 'originale']);
        $editor = User::factory()->editorOf($association)->create();

        $this->actingAs($editor);
        Filament::setCurrentPanel('associazione');
        Filament::setTenant($association);

        Livewire::test(EditAssociationProfile::class)
            ->fillForm([
                'short_description' => 'Aiutiamo chi ha bisogno.',
                'phone' => '080 000000',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $association->refresh();
        $this->assertSame('Aiutiamo chi ha bisogno.', $association->short_description);
        $this->assertSame('080 000000', $association->phone);
        $this->assertSame('Originale', $association->name);
        $this->assertSame('originale', $association->slug);
    }
}
