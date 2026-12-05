<?php

namespace Tests\Feature;

use App\Models\Association;
use App\Models\User;
use Database\Seeders\AssociationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_the_23_associations_with_current_slugs(): void
    {
        $this->seed(AssociationSeeder::class);
        $this->seed(AssociationSeeder::class); // idempotente

        $this->assertSame(23, Association::count());
        $this->assertTrue(Association::where('slug', 'cittadinanza-attiva')->exists());
    }

    public function test_seeded_slugs_are_not_reserved(): void
    {
        $this->assertEmpty(array_intersect(
            array_keys(AssociationSeeder::ASSOCIATIONS),
            Association::reservedSlugs(),
        ));
    }

    public function test_create_super_admin_command(): void
    {
        $this->artisan('app:crea-super-admin', [
            '--name' => 'CAV',
            '--email' => 'cav@example.test',
            '--password' => 'password-lunga',
        ])->assertSuccessful();

        $this->assertTrue(User::where('email', 'cav@example.test')->firstOrFail()->isSuperAdmin());
    }

    public function test_create_super_admin_command_promotes_existing_user(): void
    {
        $user = User::factory()->create(['email' => 'esistente@example.test']);

        $this->artisan('app:crea-super-admin', ['--email' => 'esistente@example.test'])
            ->assertSuccessful();

        $this->assertTrue($user->refresh()->isSuperAdmin());
    }
}
