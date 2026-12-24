<?php

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\ForumWelcomeSeeder;

test('welcome seeder creates the 404 author with a marked answer and likes', function () {
    $this->seed(ForumWelcomeSeeder::class);
    $this->seed(ForumWelcomeSeeder::class);

    $author = User::where('username', '404')->sole();
    expect($author->name)->toBe('404')
        ->and($author->hasVerifiedEmail())->toBeTrue()
        ->and($author->isActive())->toBeTrue();

    $post = Post::where('author_id', $author->id)->sole();
    $marked = $post->markedComments()->sole();
    $topLevel = $post->comments()->whereNull('parent_id')->orderBy('id')->get();

    expect($post->title)->toBe('Bienvenido a Red404')
        ->and($post->type)->toBe(Post::CONTRIBUTION)
        ->and($post->category->slug)->toBe('programacion-general')
        ->and($post->tags()->pluck('tags.key')->sort()->values()->all())->toBe(['laravel', 'php'])
        ->and($post->likes()->count())->toBe(2)
        ->and($marked->is_answer)->toBeTrue()
        ->and($marked->author->username)->toBe('test')
        ->and($topLevel)->toHaveCount(2)
        ->and($post->comments()->whereNotNull('parent_id')->count())->toBe(2)
        ->and(Comment::where('post_id', $post->id)->where('parent_id', $marked->id)->count())->toBe(2)
        ->and(Comment::where('post_id', $post->id)->whereNotNull('reply_to_id')->count())->toBe(2);

    $this->get(route('posts.show', $post))
        ->assertOk()
        ->assertSee('Bienvenido a Red404')
        ->assertSee('Comentario de prueba')
        ->assertSee('Respuesta');
});
