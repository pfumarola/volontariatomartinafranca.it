<?php

namespace Database\Factories;

use App\Models\Association;
use App\Models\Document;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'association_id' => Association::factory(),
            'title' => 'Bilancio '.fake()->year(),
            'file' => 'associazioni/prova/documenti/'.fake()->uuid().'.pdf',
            'original_name' => 'bilancio.pdf',
            'is_published' => true,
        ];
    }

    public function unpublished(): static
    {
        return $this->state(fn () => ['is_published' => false]);
    }
}
