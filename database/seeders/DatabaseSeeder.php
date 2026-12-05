<?php

namespace Database\Seeders;

use App\Models\Association;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AssociationSeeder::class);

        // Utenti di prova solo in locale. In produzione il super admin
        // si crea con: php artisan app:crea-super-admin
        if (app()->environment('local')) {
            User::factory()->superAdmin()->create([
                'name' => 'Super admin',
                'email' => 'admin@example.test',
            ]);

            User::factory()
                ->editorOf(Association::query()->where('slug', 'cittadinanza-attiva')->firstOrFail())
                ->create([
                    'name' => 'Editor Cittadinanzattiva',
                    'email' => 'editor@example.test',
                ]);
        }
    }
}
