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
        ['type' => 'paragraph', 'attrs' => ['textAlign' => 'center'], 'content' => [['type' => 'text', 'text' => 'Primer párrafo con texto para la publicación.']]],
        ['type' => 'codeBlock', 'attrs' => ['language' => 'php'], 'content' => [['type' => 'text', 'text' => "    echo '<p>';"]]],
        ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Párrafo intermedio.']]],
        ['type' => 'image', 'attrs' => ['src' => $image, 'alt' => 'Diagrama']],
        ['type' => 'heading', 'attrs' => ['level' => 2, 'textAlign' => 'right'], 'content' => [['type' => 'text', 'text' => 'Conclusión']]],
    ]];

    $this->post(route('posts.store'), [
        'title' => 'Una pregunta sobre código PHP',
        'type' => Post::QUESTION,
        'category_id' => $category->id,
        'tag_names' => [$tag->name],
        'document' => json_encode($document),
    ])->assertRedirectToRoute('posts.show', $post = Post::sole());

    expect($post->document)->toEqual($document);
    $this->get(route('posts.show', $post))->assertOk()
        ->assertSeeInOrder(['Primer párrafo', '    echo', 'Párrafo intermedio', 'Diagrama', 'Conclusión'])
        ->assertSeeHtml('<p style="text-align: center">')
        ->assertSeeHtml('<h2 style="text-align: right">')
        ->assertDontSee('data-editor-toolbar', escape: false);
    $this->get($image)->assertOk();
});

test('authors can save drafts privately and publish them from their profile', function () {
    $author = User::factory()->create();
    $category = Category::factory()->create();
    $tag = Tag::factory()->create();
    $document = json_encode(Post::factory()->make()->document, JSON_THROW_ON_ERROR);

    $this->actingAs($author)->post(route('posts.store'), [
        'title' => 'Borrador privado de una publicación',
        'type' => Post::QUESTION,
        'category_id' => $category->id,
        'tag_names' => [$tag->name],
        'document' => $document,
        'status' => 'draft',
    ])->assertRedirectToRoute('users.show', ['user' => $author->username, 'tab' => 'drafts']);

    $draft = Post::query()->where('title', 'Borrador privado de una publicación')->firstOrFail();
    expect($draft->published_at)->toBeNull();

    $profile = route('users.show', ['user' => $author->username, 'tab' => 'posts']);
    $this->actingAs($author)->get($profile)->assertOk()->assertDontSee('Borrador privado de una publicación');
    $drafts = route('users.show', ['user' => $author->username, 'tab' => 'drafts']);
    $this->actingAs($author)->get($drafts)->assertOk()->assertSee('Borrador privado de una publicación')->assertSee('Borrador');
    $this->actingAs(User::factory()->create())->get($drafts)->assertNotFound();
    $this->get(route('home'))->assertOk()->assertDontSee('Borrador privado de una publicación');

    $this->actingAs($author)->get(route('posts.edit', $draft))->assertOk()->assertSee('Guardar borrador');
    $this->actingAs($author)->patch(route('posts.update', $draft), [
        'title' => $draft->title,
        'category_id' => $category->id,
        'tag_names' => [$tag->name],
        'document' => json_encode($draft->document),
        'status' => 'published',
    ])->assertRedirectToRoute('posts.show', $draft);

    expect($draft->fresh()->published_at)->not->toBeNull();
});

test('rejects a formatting-only post and leaves no publication behind', function () {
    $user = User::factory()->create();
    $category = Category::factory()->create();
    $tag = Tag::factory()->create();

    $this->actingAs($user)->postJson(route('posts.store'), [
        'title' => 'Pregunta sin texto sustancial',
        'type' => Post::QUESTION,
        'category_id' => $category->id,
        'tag_names' => [$tag->name],
        'document' => '{"type":"doc","content":[{"type":"paragraph"}]}',
    ])->assertUnprocessable()->assertJsonValidationErrors('document');

    $this->assertDatabaseCount('posts', 0);
});

test('rejects unsupported text alignment in rich content', function () {
    $author = User::factory()->create();
    $category = Category::factory()->create();
    $document = ['type' => 'doc', 'content' => [
        ['type' => 'paragraph', 'attrs' => ['textAlign' => 'distributed'], 'content' => [
            ['type' => 'text', 'text' => 'Contenido suficientemente extenso para probar la validación de alineación.'],
        ]],
    ]];

    $this->actingAs($author)->postJson(route('posts.store'), [
        'title' => 'Alineación no permitida',
        'type' => Post::QUESTION,
        'category_id' => $category->id,
        'tag_names' => ['prueba'],
        'document' => json_encode($document),
    ])->assertUnprocessable()->assertJsonValidationErrors('document');

    $this->assertDatabaseCount('posts', 0);
});

test('the editor supports level-one headings and justified text alignment', function () {
    $author = User::factory()->create();
    $document = ['type' => 'doc', 'content' => [
        ['type' => 'heading', 'attrs' => ['level' => 1], 'content' => [['type' => 'text', 'text' => 'Título principal']]],
        ['type' => 'paragraph', 'attrs' => ['textAlign' => 'justify'], 'content' => [
            ['type' => 'text', 'text' => 'Este párrafo puede alinearse a ambos márgenes desde el menú contextual.'],
        ]],
    ]];

    $response = $this->actingAs($author)->postJson(route('editor.preview'), [
        'document' => json_encode($document),
    ])->assertOk();

    expect($response->json('html'))->toContain('<h1>Título principal</h1>')
        ->toContain('<p style="text-align: justify">Este párrafo puede alinearse a ambos márgenes desde el menú contextual.</p>');
});

test('an author can add a category and tags while reusing an existing tag', function () {
    $author = User::factory()->create();
    $tag = Tag::factory()->create(['name' => 'C++', 'key' => 'c++']);
    $draft = Post::factory()->make(['category_id' => null, 'author_id' => $author->id]);

    $this->actingAs($author)->post(route('posts.store'), [
        'title' => $draft->title,
        'type' => Post::QUESTION,
        'category_name' => 'Sistemas embebidos',
        'tag_names' => ['c++', '  Microcontroladores  ', 'C#'],
        'document' => json_encode($draft->document),
    ])->assertRedirectToRoute('posts.show', $post = Post::sole());

    expect($post->category->name)->toBe('Sistemas embebidos')
        ->and($post->tags()->pluck('name')->sort(SORT_STRING)->values()->all())->toBe(['C#', 'C++', 'Microcontroladores']);
    $this->assertDatabaseCount('categories', 1);
    $this->assertDatabaseCount('tags', 3);
});

test('authors reuse a closely matching category when editing a post', function (string $categoryName) {
    $category = Category::factory()->create(['name' => 'Programación web', 'slug' => 'programacion-web']);
    $post = Post::factory()->for($category)->create();
    $tag = Tag::factory()->create(['name' => 'Laravel', 'key' => 'laravel']);
    $post->tags()->attach($tag);

    $this->actingAs($post->author)->patch(route('posts.update', $post), [
        'title' => $post->title,
        'category_name' => $categoryName,
        'tag_names' => ['Laravel'],
        'document' => json_encode($post->document),
    ])->assertRedirectToRoute('posts.show', $post)
        ->assertSessionHas('status', 'Se guardó la publicación. Categoría seleccionada: Programación web.');

    expect($post->fresh()->category_id)->toBe($category->id)
        ->and($post->fresh()->tags->pluck('name')->all())->toBe(['Laravel']);
    $this->assertDatabaseCount('categories', 1);
})->with(['PROGRAMACION WEB', 'Programacion we']);

test('adding more than five tags does not leave new tag entries behind', function () {
    $author = User::factory()->create();
    $tag = Tag::factory()->create(['name' => 'PHP', 'key' => 'php']);
    $draft = Post::factory()->make(['category_id' => null, 'author_id' => $author->id]);

    $this->actingAs($author)->postJson(route('posts.store'), [
        'title' => $draft->title,
        'type' => Post::QUESTION,
        'category_name' => 'Computación gráfica',
        'tag_names' => ['Vectores', 'GLSL', 'Ray tracing', 'Vulkan', 'OpenGL', 'DirectX'],
        'document' => json_encode($draft->document),
    ])->assertUnprocessable()->assertJsonValidationErrors([
        'tag_names' => 'Puedes añadir hasta cinco etiquetas por publicación.',
    ]);

    $this->assertDatabaseCount('categories', 0);
    $this->assertDatabaseCount('posts', 0);
    $this->assertDatabaseCount('tags', 1);
});

test('the post editor uses an Enter-to-add tag field without a catalog', function () {
    $author = User::factory()->create();
    Tag::factory()->create(['name' => 'Laravel']);

    $this->actingAs($author)->get(route('posts.create'))
        ->assertOk()
        ->assertSee('data-tag-input', escape: false)
        ->assertSee('data-tag-entry', escape: false)
        ->assertSeeHtml('<span data-tag-count>0</span>/5')
        ->assertDontSee('Elegir del catálogo')
        ->assertDontSee('composer-tag-catalog', escape: false)
        ->assertDontSee('separadas por comas');
});

test('the post editor offers a custom category through Otra', function () {
    $author = User::factory()->create();

    $this->actingAs($author)->get(route('posts.create'))
        ->assertOk()
        ->assertSee('data-category-select', escape: false)
        ->assertSee('data-custom-category-field', escape: false)
        ->assertSee('Nombre de la categoría');
});

test('editing a post loads its tags as removable tag entries', function () {
    $post = Post::factory()->create();
    $tag = Tag::factory()->create(['name' => 'Laravel', 'key' => 'laravel']);
    $post->tags()->attach($tag);

    $this->actingAs($post->author)->get(route('posts.edit', $post))
        ->assertOk()
        ->assertSee('data-tag-name="Laravel"', escape: false)
        ->assertSee('name="tag_names[]" value="Laravel"', escape: false)
        ->assertSee('Quitar Laravel')
        ->assertDontSee('Elegir del catálogo');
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

test('images can be resized and placed next to the text when publishing', function () {
    Storage::fake('local');
    $author = User::factory()->create();
    $category = Category::factory()->create();
    $tag = Tag::factory()->create();
    $image = $this->actingAs($author)->postJson(route('media.store'), [
        'image' => UploadedFile::fake()->image('pluma.png'),
    ])->assertCreated()->json('src');
    $document = ['type' => 'doc', 'content' => [
        ['type' => 'image', 'attrs' => ['src' => $image, 'alt' => 'Pluma', 'size' => 'small', 'float' => 'left']],
        ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'El párrafo acompaña a la imagen y fluye a su alrededor sin perder legibilidad.']]],
    ]];

    $response = $this->post(route('posts.store'), [
        'title' => 'Una publicación con la imagen junto al texto',
        'type' => Post::QUESTION,
        'category_id' => $category->id,
        'tag_names' => [$tag->name],
        'document' => json_encode($document),
    ])->assertRedirectToRoute('posts.show', $post = Post::sole());

    $this->get(route('posts.show', $post))->assertOk()
        ->assertSeeHtml('<img loading="lazy" class="img-small img-left" src="'.$image.'" alt="Pluma">');
});

test('the editor rejects image layouts outside the supported options', function () {
    $author = User::factory()->create();
    $upload = MediaUpload::factory()->create(['user_id' => $author->id]);

    foreach ([['size' => 'gigante'], ['float' => 'diagonal']] as $layout) {
        $this->actingAs($author)->postJson(route('editor.preview'), [
            'document' => json_encode(['type' => 'doc', 'content' => [
                ['type' => 'image', 'attrs' => ['src' => route('media.show', $upload, false), 'alt' => 'Pluma', ...$layout]],
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Un texto suficientemente largo para que la validación de la imagen sea el único motivo del rechazo.']]],
            ]]),
        ])->assertUnprocessable()->assertJsonValidationErrors('document');
    }
});

test('side-by-side image layouts and text render safely', function () {
    $author = User::factory()->create();
    $upload = MediaUpload::factory()->create(['user_id' => $author->id]);
    $document = ['type' => 'doc', 'content' => [
        ['type' => 'image', 'attrs' => ['src' => route('media.show', $upload, false), 'alt' => 'Imagen lateral', 'float' => 'left', 'scale' => 30]],
        ['type' => 'paragraph', 'attrs' => ['textAlign' => 'left'], 'content' => [['type' => 'text', 'text' => 'Este texto puede colocarse junto a una imagen sin superponerse.']]],
    ]];

    $response = $this->actingAs($author)->postJson(route('editor.preview'), [
        'document' => json_encode($document),
    ])->assertOk();

    $html = $response->json('html');
    expect($html)->toContain('class="img-left"')
        ->toContain('<p style="text-align: left">Este texto puede colocarse junto a una imagen sin superponerse.</p>');

    $this->actingAs($author)->postJson(route('editor.preview'), [
        'document' => json_encode(['type' => 'doc', 'content' => [
            ['type' => 'image', 'attrs' => ['src' => route('media.show', $upload, false), 'alt' => 'Obsoleto', 'float' => 'behind', 'scale' => 40]],
        ]]),
    ])->assertUnprocessable()->assertJsonValidationErrors('document');
});

test('table content saves and renders with safe cell formatting and escaped text', function () {
    $author = User::factory()->create();
    $category = Category::factory()->create();
    $tag = Tag::factory()->create();
    $document = ['type' => 'doc', 'content' => [
        ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'El resumen tiene texto suficiente para publicar esta tabla con seguridad.']]],
        ['type' => 'table', 'content' => [
            ['type' => 'tableRow', 'content' => [
                ['type' => 'tableHeader', 'attrs' => ['colspan' => 1, 'rowspan' => 1, 'colwidth' => null, 'align' => 'center'], 'content' => [
                    ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Encabezado']]],
                ]],
                ['type' => 'tableHeader', 'attrs' => ['colspan' => 1, 'rowspan' => 1, 'colwidth' => null, 'align' => null], 'content' => [
                    ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Columna']]],
                ]],
            ]],
            ['type' => 'tableRow', 'content' => [
                ['type' => 'tableCell', 'attrs' => ['colspan' => 1, 'rowspan' => 1, 'colwidth' => null, 'align' => null], 'content' => [
                    ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => '<script>alert(1)</script>']]],
                ]],
                ['type' => 'tableCell', 'attrs' => ['colspan' => 1, 'rowspan' => 1, 'colwidth' => null, 'align' => null], 'content' => [
                    ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Contenido']]],
                ]],
            ]],
            ['type' => 'tableRow', 'content' => [
                ['type' => 'tableCell', 'attrs' => ['colspan' => 2, 'rowspan' => 1, 'colwidth' => null, 'align' => 'left'], 'content' => [
                    ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Fila combinada']]],
                ]],
            ]],
        ]],
    ]];

    $response = $this->actingAs($author)->postJson(route('editor.preview'), [
        'document' => json_encode($document),
    ])->assertOk();

    expect($response->json('html'))->toContain('<div class="tableWrapper"><table><tbody><tr>')
        ->toContain('<th style="text-align: center"><p>Encabezado</p></th>')
        ->toContain('<td><p>&lt;script&gt;alert(1)&lt;/script&gt;</p></td>')
        ->toContain('<td colspan="2" style="text-align: left"><p>Fila combinada</p></td>')
        ->not->toContain('<script>alert(1)</script>');

    $this->actingAs($author)->post(route('posts.store'), [
        'title' => 'Una publicación con una tabla válida',
        'type' => Post::QUESTION,
        'category_id' => $category->id,
        'tag_names' => [$tag->name],
        'document' => json_encode($document),
    ])->assertRedirectToRoute('posts.show', $post = Post::sole());

    expect($post->document)->toEqual($document);
    $this->get(route('posts.show', $post))->assertOk()
        ->assertSeeHtml('<th style="text-align: center"><p>Encabezado</p></th>')
        ->assertSeeHtml('<td><p>&lt;script&gt;alert(1)&lt;/script&gt;</p></td>')
        ->assertSeeHtml('<td colspan="2" style="text-align: left"><p>Fila combinada</p></td>');
});

test('the editor rejects malformed table dimensions and unsupported cell attributes', function () {
    $author = User::factory()->create();
    $cell = ['type' => 'tableCell', 'attrs' => ['colspan' => 1, 'rowspan' => 1, 'colwidth' => null, 'align' => null], 'content' => [
        ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'celda']]],
    ]];
    $otherCell = ['type' => 'tableCell', 'content' => [['type' => 'paragraph']]];
    $table = ['type' => 'table', 'content' => [
        ['type' => 'tableRow', 'content' => [$cell, $otherCell]],
        ['type' => 'tableRow', 'content' => [$cell]],
    ]];

    $this->actingAs($author)->postJson(route('editor.preview'), [
        'document' => json_encode(['type' => 'doc', 'content' => [$table]]),
    ])->assertUnprocessable()->assertJsonValidationErrors('document');

    $invalidSpanCell = [...$cell, 'attrs' => ['colspan' => 0, 'rowspan' => 1, 'colwidth' => null, 'align' => 'center']];
    $this->actingAs($author)->postJson(route('editor.preview'), [
        'document' => json_encode(['type' => 'doc', 'content' => [[
            'type' => 'table',
            'content' => [['type' => 'tableRow', 'content' => [$invalidSpanCell]]],
        ]]]),
    ])->assertUnprocessable()->assertJsonValidationErrors('document');

    $mergedCell = [...$cell, 'attrs' => ['colspan' => 2, 'rowspan' => 1, 'colwidth' => null, 'align' => 'center']];
    $incompleteMergedTable = ['type' => 'table', 'content' => [
        ['type' => 'tableRow', 'content' => [$mergedCell]],
        ['type' => 'tableRow', 'content' => [$cell]],
    ]];
    $this->actingAs($author)->postJson(route('editor.preview'), [
        'document' => json_encode(['type' => 'doc', 'content' => [$incompleteMergedTable]]),
    ])->assertUnprocessable()->assertJsonValidationErrors('document');

    $overflowRowspanCell = [...$cell, 'attrs' => ['colspan' => 1, 'rowspan' => 2, 'colwidth' => null, 'align' => null]];
    $this->actingAs($author)->postJson(route('editor.preview'), [
        'document' => json_encode(['type' => 'doc', 'content' => [[
            'type' => 'table',
            'content' => [['type' => 'tableRow', 'content' => [$overflowRowspanCell]]],
        ]]]),
    ])->assertUnprocessable()->assertJsonValidationErrors('document');
});

test('images can be scaled gradually and stay sharp when resized', function () {
    Storage::fake('local');
    $author = User::factory()->create();
    $category = Category::factory()->create();
    $tag = Tag::factory()->create();
    $image = $this->actingAs($author)->postJson(route('media.store'), [
        'image' => UploadedFile::fake()->image('pluma.png', 320, 200),
    ])->assertCreated()->json('src');
    $badge = $this->actingAs($author)->postJson(route('media.store'), [
        'image' => UploadedFile::fake()->image('insignia.png', 24, 24),
    ])->assertCreated()->json('src');
    $document = ['type' => 'doc', 'content' => [
        ['type' => 'image', 'attrs' => ['src' => $image, 'alt' => 'Pluma', 'scale' => 45, 'float' => 'left', 'width' => 320, 'height' => 200]],
        ['type' => 'image', 'attrs' => ['src' => $badge, 'alt' => 'Insignia', 'scale' => 30, 'pixelated' => true, 'width' => 24, 'height' => 24]],
        ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Un párrafo lo bastante largo para acompañar a las dos imágenes y comprobar su escala.']]],
    ]];

    $this->post(route('posts.store'), [
        'title' => 'Una publicación con imágenes a escala gradual',
        'type' => Post::QUESTION,
        'category_id' => $category->id,
        'tag_names' => [$tag->name],
        'document' => json_encode($document),
    ])->assertRedirectToRoute('posts.show', $post = Post::sole());

    $this->get(route('posts.show', $post))->assertOk()
        ->assertSeeHtml('<img loading="lazy" class="img-left" style="width: 45%; max-width: min(100%, 320px);" width="320" height="200" src="'.$image.'" alt="Pluma">')
        ->assertSeeHtml('<img loading="lazy" class="img-pixelated" style="width: 30%; max-width: 100%;" width="24" height="24" src="'.$badge.'" alt="Insignia">');
});

test('the editor rejects image scales outside the supported range', function () {
    $author = User::factory()->create();
    $upload = MediaUpload::factory()->create(['user_id' => $author->id]);

    foreach ([150, 0, '60'] as $scale) {
        $this->actingAs($author)->postJson(route('editor.preview'), [
            'document' => json_encode(['type' => 'doc', 'content' => [
                ['type' => 'image', 'attrs' => ['src' => route('media.show', $upload, false), 'alt' => 'Pluma', 'scale' => $scale]],
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Un texto suficientemente largo para que la validación de la escala sea el único motivo del rechazo.']]],
            ]]),
        ])->assertUnprocessable()->assertJsonValidationErrors('document');
    }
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
