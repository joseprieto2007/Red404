<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $text = fake()->paragraph(4);

        return [
            'author_id' => User::factory(),
            'category_id' => Category::factory(),
            'type' => Post::QUESTION,
            'title' => fake()->sentence(7),
            'document' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]]]],
            'body_text' => $text,
            'published_at' => now(),
        ];
    }

    public function contribution(): static
    {
        return $this->state(['type' => Post::CONTRIBUTION]);
    }

    public function hidden(): static
    {
        return $this->state(['hidden_at' => now()]);
    }

    public function closed(): static
    {
        return $this->state(['closed_at' => now()]);
    }
}
