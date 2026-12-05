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
