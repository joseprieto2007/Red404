<?php

namespace Database\Factories;

use App\Models\BadgeFamily;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BadgeFamily>
 */
class BadgeFamilyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'slug' => fake()->unique()->slug(),
            'description' => fake()->sentence(),
            'rule_type' => 'posts_count',
            'is_active' => true,
            'is_permanent' => false,
            'notifications_enabled' => true,
        ];
    }
}
