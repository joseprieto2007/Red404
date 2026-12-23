<?php

use App\Models\Category;
use App\Models\MediaUpload;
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

    expect($post->document)->toEqual($document);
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

test('an editor rejects someone else’s media reference', function () {
    $author = User::factory()->create();
    $upload = MediaUpload::factory()->create();

    $this->actingAs($author)->postJson(route('editor.preview'), [
        'document' => json_encode(['type' => 'doc', 'content' => [
            ['type' => 'image', 'attrs' => ['src' => route('media.show', $upload, false), 'alt' => 'Diagrama']],
        ]]),
    ])->assertUnprocessable()->assertJsonValidationErrors('document');
});

test('media upload validation rejects unsupported files and images over the size limit', function () {
    $user = User::factory()->create();
    Storage::fake('local');

    $this->actingAs($user)->postJson(route('media.store'), ['image' => UploadedFile::fake()->create('archivo.txt', 1)])
        ->assertUnprocessable()->assertJsonValidationErrors('image');
    $this->postJson(route('media.store'), ['image' => UploadedFile::fake()->image('grande.png')->size(5121)])
        ->assertUnprocessable()->assertJsonValidationErrors('image');
    $this->assertDatabaseCount('media_uploads', 0);
});

test('an image attached to hidden content is unavailable even at its original URL', function () {
    Storage::fake('local');
    $post = Post::factory()->hidden()->create();
    $media = MediaUpload::factory()->for($post)->create();
    Storage::disk('local')->put($media->path, 'test fixture');

    $this->get(route('media.show', $media))->assertNotFound();
});
