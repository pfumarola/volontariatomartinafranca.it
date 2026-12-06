<?php

namespace Tests\Feature;

use App\Filament\Auth\Login;
use App\Models\Association;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_lands_on_admin_panel(): void
    {
        User::factory()->superAdmin()->create(['email' => 'cav@example.test']);

        Filament::setCurrentPanel('associazione');

        Livewire::test(Login::class)
            ->fillForm(['email' => 'cav@example.test', 'password' => 'password'])
            ->call('authenticate')
            ->assertRedirect(url('/admin'));

        $this->assertAuthenticated();
    }

    public function test_editor_lands_on_own_association_even_from_admin_login(): void
    {
        $association = Association::factory()->create(['slug' => 'remakers']);
        User::factory()->editorOf($association)->create(['email' => 'editor@example.test']);

        Filament::setCurrentPanel('admin');

        Livewire::test(Login::class)
            ->fillForm(['email' => 'editor@example.test', 'password' => 'password'])
            ->call('authenticate')
            ->assertRedirect(url('/gestione/remakers'));

        $this->assertAuthenticated();
    }

    public function test_editor_who_first_opened_admin_lands_on_own_association(): void
    {
        $association = Association::factory()->create(['slug' => 'remakers']);
        User::factory()->editorOf($association)->create(['email' => 'editor@example.test']);

        // Come sulla demo: /admin rimanda al login e ricorda /admin.
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->assertSame(url('/admin'), session('url.intended'));

        Filament::setCurrentPanel('admin');

        Livewire::test(Login::class)
            ->fillForm(['email' => 'editor@example.test', 'password' => 'password'])
            ->call('authenticate')
            ->assertRedirect(url('/gestione/remakers'));
    }

    public function test_editor_logging_in_from_own_association_panel_goes_back_there(): void
    {
        $association = Association::factory()->create(['slug' => 'misericordia']);
        User::factory()->editorOf($association)->create(['email' => 'editor@example.test']);

        $this->get('/gestione/misericordia/articoli')->assertRedirect('/gestione/login');

        Filament::setCurrentPanel('associazione');

        Livewire::test(Login::class)
            ->fillForm(['email' => 'editor@example.test', 'password' => 'password'])
            ->call('authenticate')
            ->assertRedirect(url('/gestione/misericordia/articoli'));

        $this->get('/gestione/misericordia/articoli')->assertOk();
    }

    public function test_editor_of_several_associations_chooses_after_login(): void
    {
        $first = Association::factory()->create(['slug' => 'auser']);
        $second = Association::factory()->create(['slug' => 'aida']);
        $editor = User::factory()->editorOf($first)->create(['email' => 'editor@example.test']);
        $editor->associations()->attach($second, ['role' => 'editor']);

        Filament::setCurrentPanel('admin');

        Livewire::test(Login::class)
            ->fillForm(['email' => 'editor@example.test', 'password' => 'password'])
            ->call('authenticate')
            ->assertRedirect(url('/gestione/scegli-associazione'));
    }

    public function test_super_admin_goes_back_to_requested_admin_page(): void
    {
        User::factory()->superAdmin()->create(['email' => 'cav@example.test']);

        $this->get('/admin/users')->assertRedirect('/admin/login');

        Filament::setCurrentPanel('admin');

        Livewire::test(Login::class)
            ->fillForm(['email' => 'cav@example.test', 'password' => 'password'])
            ->call('authenticate')
            ->assertRedirect(url('/admin/users'));
    }

    public function test_user_without_any_panel_access_cannot_log_in(): void
    {
        User::factory()->create(['email' => 'nessuno@example.test']);

        Filament::setCurrentPanel('associazione');

        Livewire::test(Login::class)
            ->fillForm(['email' => 'nessuno@example.test', 'password' => 'password'])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::factory()->create(['email' => 'editor@example.test']);

        Filament::setCurrentPanel('associazione');

        Livewire::test(Login::class)
            ->fillForm(['email' => 'editor@example.test', 'password' => 'sbagliata'])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();
    }
}
