<?php

use Database\Seeders\ForumCatalogSeeder;
use Illuminate\Support\Facades\DB;

test('reseeding preserves the foundational categories without creating tags', function () {
    $this->seed(ForumCatalogSeeder::class);
    DB::table('categories')->where('slug', 'desarrollo-web')->update(['is_active' => false]);

    $this->seed(ForumCatalogSeeder::class);

    $this->assertDatabaseCount('categories', 8);
    $this->assertDatabaseHas('categories', ['slug' => 'desarrollo-web', 'is_active' => false]);
    $this->assertDatabaseCount('tags', 0);
});
