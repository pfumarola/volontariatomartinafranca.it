<?php

namespace Database\Factories;

use App\Enums\ContactRequestType;
use App\Models\ContactRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContactRequest>
 */
class ContactRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => ContactRequestType::Contact,
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'message' => fake()->paragraph(),
            'privacy_accepted_at' => now(),
        ];
    }

    public function volunteer(): static
    {
        return $this->state(fn () => ['type' => ContactRequestType::Volunteer]);
    }
}
