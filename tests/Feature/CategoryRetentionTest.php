<?php

use App\Models\Category;
use App\Models\Post;
use Illuminate\Support\Carbon;

test('inactive categories without posts are pruned after seven days', function () {
    Carbon::setTestNow('2026-12-23 12:00:00');

    $oldEmpty = Category::factory()->create(['is_active' => false, 'updated_at' => now()->subDays(8)]);
    $oldActive = Category::factory()->create(['is_active' => true, 'updated_at' => now()->subDays(8)]);
    $oldWithPost = Category::factory()->create(['is_active' => false, 'updated_at' => now()->subDays(8)]);
    $oldWithTrashedPost = Category::factory()->create(['is_active' => false, 'updated_at' => now()->subDays(8)]);
    $recentEmpty = Category::factory()->create(['is_active' => false, 'updated_at' => now()->subDays(6)]);
    Post::factory()->for($oldWithPost)->create();
    Post::factory()->for($oldWithTrashedPost)->create()->delete();

    $this->artisan('forum:prune-categories')->assertSuccessful();

    $this->assertDatabaseMissing('categories', ['id' => $oldEmpty->id]);
    $this->assertDatabaseHas('categories', ['id' => $oldActive->id]);
    $this->assertDatabaseHas('categories', ['id' => $oldWithPost->id]);
    $this->assertDatabaseHas('categories', ['id' => $oldWithTrashedPost->id]);
    $this->assertDatabaseHas('categories', ['id' => $recentEmpty->id]);
    $this->assertDatabaseHas('moderation_actions', [
        'actor_id' => null,
        'target_type' => 'categories',
        'target_id' => $oldEmpty->id,
        'action' => 'remove',
    ]);

    Carbon::setTestNow();
});
