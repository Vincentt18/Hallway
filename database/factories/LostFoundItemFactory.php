<?php

namespace Database\Factories;

use App\Models\LostFoundItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LostFoundItem>
 */
class LostFoundItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->randomElement(['Blue water bottle', 'Black umbrella', 'Calculator', 'House keys', 'Grey hoodie']),
            'description' => fake()->sentence(),
            'status' => fake()->randomElement(['lost', 'found']),
            'location' => fake()->randomElement(['Library', 'Gym', 'Cafeteria', 'Room 204']),
            'happened_on' => now()->subDays(fake()->numberBetween(0, 10))->toDateString(),
        ];
    }
}
