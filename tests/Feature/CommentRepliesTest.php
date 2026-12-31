<?php

use App\Livewire\CommentsSection;
use App\Livewire\HomeFeed;
use App\Models\Answer;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Livewire\Livewire;

test('the home list shows only likes and visible marked answers for every post type', function () {
    $question = Post::factory()->create(['title' => 'Pregunta con respuestas marcadas']);
    $author = User::factory()->create();
    $comment = Comment::factory()->for($question)->for($author, 'author')->create([
        'is_answer' => true,
        'body' => 'Respuesta marcada.',
    ]);
    Comment::factory()->for($question)->for($author, 'author')->create([
        'parent_id' => $comment->id,
        'is_answer' => true,
        'body' => 'Otra respuesta marcada.',
    ]);
    Comment::factory()->for($question)->for($author, 'author')->create([
        'is_answer' => true,
        'hidden_at' => now(),
        'body' => 'Respuesta oculta.',
    ]);

    Livewire::test(HomeFeed::class)
        ->assertSeeHtml('<strong>2</strong>')
        ->assertSeeHtml('<span>soluciones</span>')
        ->assertDontSeeHtml('<span>comentarios</span>')
        ->assertDontSeeHtml('<span>comentario</span>')
        ->assertSee('is-resolved', escape: false)
        ->assertSee($question->title);

    $contribution = Post::factory()->contribution()->create(['title' => 'Aporte con comentarios sin marcar']);
    Comment::factory()->for($contribution)->create();

    Livewire::test(HomeFeed::class)
        ->assertSee($contribution->title)
        ->assertSeeHtml('<strong>0</strong>')
        ->assertDontSeeHtml('<span>comentarios</span>')
        ->assertDontSeeHtml('<span>comentario</span>');
});

test('post owners can mark several comments as answers and withdraw them', function () {
    $post = Post::factory()->create();
    $owner = $post->author;
    $first = Comment::factory()->for($post)->create(['body' => 'Primera propuesta.']);
    $second = Comment::factory()->for($post)->create(['body' => 'Segunda propuesta.']);
    $this->actingAs($owner);

    Livewire::test(CommentsSection::class, ['postId' => $post->id])
        ->assertSee('Marcar como solución')
        ->call('toggleAnswer', $first->id)
        ->assertHasNoErrors()
        ->assertSee('Quitar solución')
        ->call('toggleAnswer', $second->id)
        ->assertHasNoErrors()
        ->assertSee('Solución');

    expect($first->fresh()->is_answer)->toBeTrue()
        ->and($second->fresh()->is_answer)->toBeTrue()
        ->and($first->author->notifications()->where('type', 'comment-answer')->exists())->toBeTrue();

    Livewire::test(HomeFeed::class)
        ->assertSeeHtml('<strong>2</strong>')
        ->assertSeeHtml('<span>soluciones</span>')
        ->assertSee('is-resolved', escape: false);

    Livewire::test(CommentsSection::class, ['postId' => $post->id])
        ->call('toggleAnswer', $first->id)
        ->assertHasNoErrors();

    expect($first->fresh()->is_answer)->toBeFalse();

    Livewire::test(HomeFeed::class)
        ->assertSeeHtml('<strong>1</strong>')
        ->assertSeeHtml('<span>solución</span>')
        ->assertSee('is-resolved', escape: false);

    Livewire::test(CommentsSection::class, ['postId' => $post->id])
        ->call('toggleAnswer', $second->id)
        ->assertHasNoErrors();

    Livewire::test(HomeFeed::class)
        ->assertSeeHtml('<strong>0</strong>')
        ->assertDontSee('is-resolved', escape: false);
});

test('only post owners or administrators can mark comments as answers', function () {
    $post = Post::factory()->create();
    $comment = Comment::factory()->for($post)->create(['body' => 'Comentario de otra persona.']);
    $stranger = User::factory()->create();
    $this->actingAs($stranger);

    Livewire::test(CommentsSection::class, ['postId' => $post->id])
        ->assertDontSee('Marcar como solución')
        ->call('toggleAnswer', $comment->id)
        ->assertForbidden();
    expect($comment->fresh()->is_answer)->toBeFalse();

    $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $this->actingAs($admin);

    Livewire::test(CommentsSection::class, ['postId' => $post->id])
        ->call('toggleAnswer', $comment->id)
        ->assertHasNoErrors()
        ->assertSee('Quitar solución');
    expect($comment->fresh()->is_answer)->toBeTrue();
});

test('marked answers under hidden parents do not count in the post list', function () {
    $post = Post::factory()->create();
    $parent = Comment::factory()->for($post)->create();
    $reply = Comment::factory()->for($post)->create([
        'parent_id' => $parent->id,
        'is_answer' => true,
    ]);

    expect(Post::withCount(['markedComments as answers_count'])->find($post->id)->answers_count)->toBe(1);

    $parent->forceFill(['hidden_at' => now()])->save();
    expect(Post::withCount(['markedComments as answers_count'])->find($post->id)->answers_count)->toBe(0)
        ->and(Comment::visible()->whereKey($reply->id)->exists())->toBeFalse();
});

test('comments can be answered through Livewire and notify their author', function () {
    $contribution = Post::factory()->contribution()->create();
    $comment = Comment::factory()->for($contribution)->create(['body' => 'Comentario original']);
    $replier = User::factory()->create();
    $this->actingAs($replier);

    Livewire::test(CommentsSection::class, ['postId' => $contribution->id])
        ->assertSee('Comentario original')
        ->call('startReply', $comment->id)
        ->assertSet('replyingTo', $comment->id)
        ->set('body', 'Respuesta al comentario')
        ->call('publishReply', $comment->id)
        ->assertHasNoErrors()
        ->assertSet('body', '')
        ->assertSet('replyingTo', null)
        ->assertSee('checked')
        ->assertSee('Respuesta al comentario')
        ->assertDispatched('comment-changed')
        ->assertSessionMissing('status');

    $reply = Comment::where('parent_id', $comment->id)->sole();
    expect($reply->post_id)->toBe($contribution->id)
        ->and($reply->answer_id)->toBeNull()
        ->and($reply->author_id)->toBe($replier->id)
        ->and($comment->author->notifications()->sole()->type)->toBe('comment-reply');

    $replyAuthor = User::factory()->create();
    $reply->forceFill(['author_id' => $replyAuthor->id])->save();
    $third = User::factory()->create();
    $this->actingAs($third);

    Livewire::test(CommentsSection::class, ['postId' => $contribution->id])
        ->set('body', 'Respuesta a la respuesta')
        ->call('publishReply', $reply->id)
        ->assertHasNoErrors();

    $nested = Comment::where('body', 'Respuesta a la respuesta')->sole();
    expect($nested->parent_id)->toBe($comment->id)
        ->and($nested->reply_to_id)->toBe($reply->id)
        ->and($replyAuthor->notifications()->sole()->type)->toBe('comment-reply');

    $html = Livewire::test(CommentsSection::class, ['postId' => $contribution->id])->html();
    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    libxml_clear_errors();
    $xpath = new DOMXPath($dom);
    $nestedItem = $xpath->query('//li[@id="comment-'.$nested->id.'"]')->item(0);
    $parentList = $nestedItem?->parentNode;
    $parentItem = $parentList?->parentNode;
    $replyList = $xpath->query('//li[@id="comment-'.$reply->id.'"]')->item(0)?->parentNode;

    expect($nestedItem)->not->toBeNull()
        ->and($parentList?->getAttribute('class'))->toContain('comment-replies')
        ->and($parentItem?->getAttribute('id'))->toBe('comment-'.$reply->id)
        ->and($replyList?->parentNode?->getAttribute('id'))->toBe('comment-'.$comment->id);
});

test('comment replies render as collapsible controls while preserving comment content', function () {
    $post = Post::factory()->create();
    $comment = Comment::factory()->for($post)->create(['body' => 'Comentario colapsable.']);
    Comment::factory()->for($post)->create([
        'parent_id' => $comment->id,
        'reply_to_id' => $comment->id,
        'body' => 'Respuesta colapsable.',
    ]);

    $html = Livewire::test(CommentsSection::class, ['postId' => $post->id])->html();
    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    libxml_clear_errors();
    $xpath = new DOMXPath($dom);
    $toggle = $xpath->query('//li[@id="comment-'.$comment->id.'"]/input[@class="comment-replies-toggle"]')->item(0);

    expect($toggle)->not->toBeNull()
        ->and($html)->toContain('Comentario colapsable.')
        ->and($html)->toContain('1 respuesta');
});

test('answer comment replies stay on their answer and disappear with their parent', function () {
    $question = Post::factory()->create();
    $answer = Answer::factory()->for($question)->create();
    $comment = Comment::factory()->for($question)->create([
        'answer_id' => $answer->id,
        'body' => 'Comentario de la respuesta.',
    ]);
    $replier = User::factory()->create();
    $this->actingAs($replier);

    Livewire::test(CommentsSection::class, [
        'postId' => $question->id,
        'answerId' => $answer->id,
        'nested' => true,
        'sectionId' => 'comentarios-'.$answer->id,
    ])
        ->set('body', 'Respuesta dentro de la respuesta.')
        ->call('publishReply', $comment->id)
        ->assertHasNoErrors()
        ->assertSee('Respuesta dentro de la respuesta.');

    $reply = Comment::where('parent_id', $comment->id)->sole();
    expect((int) $reply->answer_id)->toBe($answer->id);

    $comment->forceFill(['hidden_at' => now()])->save();
    expect(Comment::visible()->whereKey($reply->id)->exists())->toBeFalse();
});

test('replies can also be published through the standard comment endpoint', function () {
    $contribution = Post::factory()->contribution()->create();
    $comment = Comment::factory()->for($contribution)->create();
    $visitor = User::factory()->create();

    $this->actingAs($visitor)->post(route('comments.store', $contribution), [
        'body' => 'Respuesta desde formulario.',
        'parent_id' => $comment->id,
    ])->assertRedirect();

    $this->assertDatabaseHas('comments', [
        'post_id' => $contribution->id,
        'answer_id' => null,
        'parent_id' => $comment->id,
        'reply_to_id' => $comment->id,
        'author_id' => $visitor->id,
        'body' => 'Respuesta desde formulario.',
    ]);

    $reply = Comment::where('body', 'Respuesta desde formulario.')->sole();
    $this->actingAs($visitor)->post(route('comments.store', $contribution), [
        'body' => 'Respuesta a la respuesta desde formulario.',
        'parent_id' => $reply->id,
    ])->assertRedirect();

    $this->assertDatabaseHas('comments', [
        'post_id' => $contribution->id,
        'parent_id' => $comment->id,
        'reply_to_id' => $reply->id,
        'body' => 'Respuesta a la respuesta desde formulario.',
    ]);
});
