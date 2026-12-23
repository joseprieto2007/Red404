<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ForumDemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $this->call(ForumCatalogSeeder::class);
        $author = User::factory()->create(['password' => Str::random(40)]);
        $category = Category::where('slug', 'desarrollo-web')->firstOrFail();
        $tag = Tag::where('key', 'php')->firstOrFail();
        $question = Post::factory()->for($author, 'author')->for($category)->create();
        $contribution = Post::factory()->contribution()->for($author, 'author')->for($category)->create();
        $question->tags()->attach($tag);
        $contribution->tags()->attach($tag);
        Answer::factory()->for($question)->for($author, 'author')->create();
        Comment::factory()->for($contribution, 'post')->for($author, 'author')->create();
    }
}
