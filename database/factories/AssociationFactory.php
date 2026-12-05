<?php

namespace Database\Factories;

use App\Models\Association;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Association>
 */
class AssociationFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Associazione '.fake()->unique()->lastName();

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'short_description' => fake()->sentence(12),
            'email' => fake()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'is_published' => true,
            'sort_order' => 0,
        ];
    }

    public function unpublished(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_published' => false,
        ]);
    }
}
