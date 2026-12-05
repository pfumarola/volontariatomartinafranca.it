<?php

namespace Tests\Feature;

use App\Models\Association;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/gestione')->assertRedirect('/gestione/login');
    }

    public function test_login_pages_render(): void
    {
        $this->get('/admin/login')->assertOk();
        $this->get('/gestione/login')->assertOk();
    }

    public function test_super_admin_can_open_admin_panel_and_resources(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/associations')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/associations/create')->assertOk();
        $this->actingAs($admin)->get('/admin/users/create')->assertOk();

        $association = Association::factory()->create(['slug' => 'udel']);
        $this->actingAs($admin)->get('/admin/associations/udel/edit')->assertOk();
        $this->actingAs($admin)->get("/admin/users/{$admin->id}/edit")->assertOk();
    }

    public function test_editor_cannot_open_admin_panel(): void
    {
        $association = Association::factory()->create();
        $editor = User::factory()->editorOf($association)->create();

        $this->actingAs($editor)->get('/admin')->assertForbidden();
        $this->actingAs($editor)->get('/admin/users')->assertForbidden();
    }

    public function test_editor_can_open_own_association_panel(): void
    {
        $association = Association::factory()->create(['slug' => 'misericordia']);
        $editor = User::factory()->editorOf($association)->create();

        $this->actingAs($editor)->get('/gestione/misericordia')->assertOk();
        $this->actingAs($editor)->get('/gestione/misericordia/profile')->assertOk();
    }

    public function test_editor_is_sent_to_own_association_from_panel_root(): void
    {
        $association = Association::factory()->create(['slug' => 'auser']);
        $editor = User::factory()->editorOf($association)->create();

        $this->actingAs($editor)->get('/gestione')->assertRedirect('/gestione/auser');
    }

    public function test_editor_cannot_open_another_association_panel(): void
    {
        $own = Association::factory()->create();
        $other = Association::factory()->create(['slug' => 'altra']);
        $editor = User::factory()->editorOf($own)->create();

        $this->actingAs($editor)->get('/gestione/altra')->assertNotFound();
        $this->actingAs($editor)->get('/gestione/altra/profile')->assertNotFound();
    }

    public function test_user_without_associations_cannot_open_association_panel(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/gestione')->assertForbidden();
        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_super_admin_can_open_any_association_panel(): void
    {
        Association::factory()->create(['slug' => 'aida']);
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)->get('/gestione/aida')->assertOk();
        $this->actingAs($admin)->get('/gestione/aida/profile')->assertOk();
    }
}
