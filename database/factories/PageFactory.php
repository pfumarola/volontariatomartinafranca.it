<?php

namespace Database\Factories;

use App\Enums\PublicationStatus;
use App\Models\Association;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    public function definition(): array
    {
        $title = rtrim(fake()->sentence(3), '.');

        return [
            'association_id' => Association::factory(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 99999),
            'body' => '<p>'.fake()->paragraph().'</p>',
            'status' => PublicationStatus::Published,
            'show_in_menu' => true,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => PublicationStatus::Draft]);
    }
}
