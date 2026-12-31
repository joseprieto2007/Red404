<?php

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\ForumContentSeeder;

test('content seeder creates varied forum content and profile avatars', function () {
    $this->seed(ForumContentSeeder::class);

    $posts = Post::query()->with('author')->get();

    expect($posts)->toHaveCount(50)
        ->and($posts->pluck('author_id')->unique())->toHaveCount(50)
        ->and($posts->pluck('category_id')->unique())->toHaveCount(8)
        ->and($posts->filter(fn (Post $post): bool => str_contains(json_encode($post->document), '"textAlign":"center"'))->count())->toBe(50)
        ->and($posts->pluck('author')->filter(fn (User $user): bool => $user->avatar_path !== null))->toHaveCount(35)
        ->and(Comment::query()->count())->toBeGreaterThan(0);
});
