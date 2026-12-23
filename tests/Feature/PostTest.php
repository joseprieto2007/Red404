<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('publishes a question with ordered rich text and privately stored media', function () {
    Storage::fake('local');
    $author = User::factory()->create();
    $category = Category::factory()->create();
    $tag = Tag::factory()->create();
    $image = $this->actingAs($author)->postJson(route('media.store'), [
        'image' => UploadedFile::fake()->image('diagrama.png'),
    ])->assertCreated()->json('src');
    $document = ['type' => 'doc', 'content' => [
        ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Primer párrafo con texto para la publicación.']]],
        ['type' => 'codeBlock', 'attrs' => ['language' => 'php'], 'content' => [['type' => 'text', 'text' => "    echo '<p>';"]]],
        ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Párrafo intermedio.']]],
        ['type' => 'image', 'attrs' => ['src' => $image, 'alt' => 'Diagrama']],
        ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Conclusión']]],
    ]];

    $this->post(route('posts.store'), [
        'title' => 'Una pregunta sobre código PHP',
        'type' => Post::QUESTION,
        'category_id' => $category->id,
        'tags' => [$tag->id],
        'document' => json_encode($document),
    ])->assertRedirectToRoute('posts.show', $post = Post::sole());

    expect($post->document)->toBe($document);
    $this->get(route('posts.show', $post))->assertOk()
        ->assertSeeInOrder(['Primer párrafo', '    echo', 'Párrafo intermedio', 'Diagrama', 'Conclusión'])
        ->assertDontSee('data-editor-toolbar', escape: false);
    $this->get($image)->assertOk();
});

test('rejects a formatting-only post and leaves no publication behind', function () {
    $user = User::factory()->create();
    $category = Category::factory()->create();
    $tag = Tag::factory()->create();

    $this->actingAs($user)->postJson(route('posts.store'), [
        'title' => 'Pregunta sin texto sustancial',
        'type' => Post::QUESTION,
        'category_id' => $category->id,
        'tags' => [$tag->id],
        'document' => '{"type":"doc","content":[{"type":"paragraph"}]}',
    ])->assertUnprocessable()->assertJsonValidationErrors('document');

    $this->assertDatabaseCount('posts', 0);
});

test('search uses body text without revealing hidden publications', function () {
    $public = Post::factory()->create(['body_text' => 'Ejemplo de bucle foreach']);
    $hidden = Post::factory()->hidden()->create(['body_text' => 'Otro ejemplo de bucle foreach']);

    $this->get(route('home', ['q' => 'foreach']))->assertOk()->assertSee($public->title)->assertDontSee($hidden->title);
    $this->get(route('posts.show', $hidden))->assertNotFound();
});

test('the editor cannot be opened by an unverified account', function () {
    $this->actingAs(User::factory()->unverified()->create())->get(route('posts.create'))
        ->assertRedirectToRoute('verification.notice');
});

test('a verified suspended account cannot open the editor', function () {
    $this->actingAs(User::factory()->create(['suspended_until' => now()->addDay()]))
        ->get(route('posts.create'))->assertForbidden();
});
