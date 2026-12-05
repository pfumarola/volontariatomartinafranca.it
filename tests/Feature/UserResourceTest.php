<?php

namespace Tests\Feature;

use App\Enums\AssociationRole;
use App\Filament\Admin\Resources\Users\Pages\CreateUser;
use App\Filament\Admin\Resources\Users\Pages\EditUser;
use App\Models\Association;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UserResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->superAdmin()->create();
        $this->actingAs($this->admin);
        Filament::setCurrentPanel('admin');
    }

    public function test_super_admin_can_create_an_editor_for_an_association(): void
    {
        $association = Association::factory()->create();

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Maria Rossi',
                'email' => 'maria@example.test',
                'password' => 'una-password-lunga',
                'associations' => [$association->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::query()->where('email', 'maria@example.test')->firstOrFail();

        $this->assertFalse($user->isSuperAdmin());
        $this->assertTrue(Hash::check('una-password-lunga', $user->password));
        $this->assertTrue($user->isEditorOf($association));
        $this->assertDatabaseHas('association_user', [
            'user_id' => $user->id,
            'association_id' => $association->id,
            'role' => AssociationRole::Editor->value,
        ]);
    }

    public function test_super_admin_can_promote_a_user(): void
    {
        $user = User::factory()->create();

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->fillForm(['is_super_admin' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($user->refresh()->isSuperAdmin());
    }

    public function test_password_is_kept_when_left_empty(): void
    {
        $user = User::factory()->create();
        $hash = $user->password;

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->fillForm(['name' => 'Nuovo nome', 'password' => ''])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($hash, $user->refresh()->password);
        $this->assertSame('Nuovo nome', $user->name);
    }

    public function test_super_admin_cannot_demote_or_delete_themselves(): void
    {
        Livewire::test(EditUser::class, ['record' => $this->admin->getRouteKey()])
            ->assertFormFieldDisabled('is_super_admin')
            ->assertActionHidden('delete');
    }

    public function test_is_super_admin_is_not_mass_assignable(): void
    {
        $user = User::create([
            'name' => 'Prova',
            'email' => 'prova@example.test',
            'password' => 'password-lunga',
            'is_super_admin' => true,
        ]);

        $this->assertFalse($user->refresh()->isSuperAdmin());
    }
}
