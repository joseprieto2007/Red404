<?php

use Database\Seeders\ForumCatalogSeeder;
use Illuminate\Support\Facades\DB;

test('reseeding preserves a deactivated category and the distinct C family tags', function () {
    $this->seed(ForumCatalogSeeder::class);
    DB::table('categories')->where('slug', 'desarrollo-web')->update(['is_active' => false]);

    $this->seed(ForumCatalogSeeder::class);

    $this->assertDatabaseCount('categories', 10);
    $this->assertDatabaseHas('categories', ['slug' => 'desarrollo-web', 'is_active' => false]);
    $this->assertDatabaseHas('tags', ['key' => 'c++']);
    $this->assertDatabaseHas('tags', ['key' => 'c#']);
});
