<?php

namespace Database\Factories;

use App\Enums\PostType;
use App\Enums\PublicationStatus;
use App\Models\Association;
use App\Models\Post;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    public function definition(): array
    {
        $title = rtrim(fake()->sentence(5), '.');

        return [
            'association_id' => Association::factory(),
            'type' => PostType::News,
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 99999),
            'excerpt' => fake()->sentence(15),
            'body' => '<p>'.fake()->paragraph().'</p>',
            'status' => PublicationStatus::Published,
            'published_at' => now()->subDay(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => PublicationStatus::Draft, 'published_at' => null]);
    }

    public function event(?DateTimeInterface $startsAt = null): static
    {
        return $this->state(fn () => [
            'type' => PostType::Event,
            'event_starts_at' => $startsAt ?? now()->addWeek(),
            'event_location' => 'Chiostro di San Domenico',
        ]);
    }
}
