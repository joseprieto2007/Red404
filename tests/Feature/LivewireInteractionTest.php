<?php

use App\Livewire\AnswersSection;
use App\Livewire\CommentsSection;
use App\Livewire\HomeFeed;
use App\Livewire\PostActions;
use App\Livewire\PostLike;
use App\Livewire\ReportButton;
use App\Models\Answer;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

test('the feed loads role associations in one batch for many authors', function () {
    Post::factory()->count(10)->create();
    DB::enableQueryLog();

    $this->get(route('home'))->assertOk();

    $roles = collect(DB::getQueryLog())->filter(fn (array $query): bool => str_contains($query['query'], 'model_has_roles'));
    expect($roles)->toHaveCount(1);
});

test('the home feed searches and filters in real time', function () {
    $category = Category::factory()->create(['name' => 'PHP']);
    $public = Post::factory()->for($category)->create([
        'title' => 'Recorrer arreglos con foreach',
        'body_text' => 'Una explicación sobre el bucle foreach en PHP.',
    ]);
    $other = Post::factory()->create([
        'title' => 'Consulta sobre consultas SQL',
        'body_text' => 'Cómo optimizar un SELECT.',
    ]);
    $hidden = Post::factory()->hidden()->create([
        'title' => 'Recorrer arreglos ocultos',
        'body_text' => 'También menciona foreach.',
    ]);

    Livewire::test(HomeFeed::class)
        ->set('q', 'foreach')
        ->assertSee($public->title)
        ->assertDontSee($other->title)
        ->assertDontSee($hidden->title)
        ->set('category', $category->slug)
        ->assertSee($public->title)
        ->assertDontSee($other->title)
        ->call('clearFilters')
        ->assertSet('q', '')
        ->assertSet('category', '')
        ->assertSet('filter', 'all')
        ->assertSee($other->title);
});

test('the home feed shows category badges with visible post counts', function () {
    $category = Category::factory()->create(['name' => 'Categoría destacada', 'slug' => 'programacion-general']);
    Post::factory()->for($category)->create();
    Post::factory()->for($category)->hidden()->create();

    Livewire::test(HomeFeed::class)
        ->assertSee('Categoría destacada')
        ->assertSeeHtml('<strong>1</strong>')
        ->call('toggleCategory', 'categoria-destacada')
        ->assertSet('category', 'categoria-destacada')
        ->call('toggleCategory', 'categoria-destacada')
        ->assertSet('category', '');
});

test('pinned posts are prioritized only in the all feed view', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $pinned = Post::factory()->create([
        'title' => 'Publicación fijada',
        'created_at' => now()->subDay(),
        'pinned_until' => now()->addDay(),
        'pin_duration_hours' => 80,
    ]);
    $recent = Post::factory()->create([
        'title' => 'Publicación reciente',
        'created_at' => now(),
    ]);

    $component = Livewire::actingAs($administrator)->test(HomeFeed::class)
        ->set('filter', 'recent')
        ->assertDontSee('data-pin-open', escape: false)
        ->set('filter', 'all')
        ->assertSee($pinned->title)
        ->assertSee($recent->title)
        ->assertSee('data-pin-open', escape: false)
        ->assertSeeHtml('value="custom" data-pin-custom-radio checked')
        ->assertSeeHtml('name="custom_duration"')
        ->assertSeeHtml('value="80"')
        ->assertSee('Editar periodo')
        ->assertSee('Quitar fijado');
});

test('a category becomes visible after three published posts use it', function () {
    $category = Category::factory()->create(['name' => 'Inteligencia artificial', 'slug' => 'inteligencia-artificial']);
    Post::factory()->count(3)->for($category)->create();

    Livewire::test(HomeFeed::class)
        ->assertSee('Inteligencia artificial');
});

test('the home feed uses the Red404 pagination presentation', function () {
    Post::factory()->count(26)->create();

    Livewire::test(HomeFeed::class)
        ->assertSee('pagination-nav', escape: false)
        ->assertSee('Mostrando');
});

test('the home feed toggles question and contribution badges', function () {
    Livewire::test(HomeFeed::class)
        ->assertSee('Preguntas')
        ->assertSee('Aportes')
        ->call('toggleType', Post::QUESTION)
        ->assertSet('type', Post::QUESTION)
        ->call('toggleType', Post::CONTRIBUTION)
        ->assertSet('type', Post::QUESTION.','.Post::CONTRIBUTION)
        ->call('toggleType', Post::QUESTION)
        ->assertSet('type', Post::CONTRIBUTION);
});

test('the resolved home filter shows questions with marked solutions', function () {
    $resolved = Post::factory()->create(['type' => Post::QUESTION, 'title' => 'Pregunta con solución marcada']);
    Comment::factory()->for($resolved)->create(['is_answer' => true]);
    $resolvedContribution = Post::factory()->create(['type' => Post::CONTRIBUTION, 'title' => 'Aporte con solución marcada']);
    Comment::factory()->for($resolvedContribution)->create(['is_answer' => true]);
    $unresolved = Post::factory()->create(['type' => Post::QUESTION, 'title' => 'Pregunta todavía abierta']);

    Livewire::test(HomeFeed::class)
        ->set('filter', 'resolved')
        ->assertSee($resolved->title)
        ->assertSee($resolvedContribution->title)
        ->assertDontSee($unresolved->title);
});

test('post and answer likes toggle without a page reload or status flash', function () {
    $post = Post::factory()->create();
    $viewer = User::factory()->create();
    $answer = Answer::factory()->for($post)->create();
    $this->actingAs($viewer);

    Livewire::test(PostLike::class, ['postId' => $post->id, 'count' => 0, 'liked' => false, 'canLike' => true])
        ->call('toggle')
        ->assertSet('liked', true)
        ->assertSet('count', 1)
        ->assertSee('Quitar Me gusta')
        ->assertSessionMissing('status');
    $this->assertDatabaseHas('post_likes', ['post_id' => $post->id, 'user_id' => $viewer->id]);

    Livewire::test(PostLike::class, ['postId' => $post->id, 'count' => 1, 'liked' => true, 'canLike' => true])
        ->call('toggle')
        ->assertSet('liked', false)
        ->assertSet('count', 0)
        ->assertSee('Dar Me gusta');
    $this->assertDatabaseMissing('post_likes', ['post_id' => $post->id, 'user_id' => $viewer->id]);

    Livewire::test(PostActions::class, ['postId' => $post->id])
        ->call('toggleLike')
        ->assertSee('Quitar Me gusta')
        ->assertSessionMissing('status');
    $this->assertDatabaseHas('post_likes', ['post_id' => $post->id, 'user_id' => $viewer->id]);

    Livewire::test(PostActions::class, ['postId' => $post->id])
        ->call('toggleBookmark')
        ->assertSee('Guardado')
        ->assertSessionMissing('status');
    $this->assertDatabaseHas('bookmarks', ['post_id' => $post->id, 'user_id' => $viewer->id]);

    Livewire::test(AnswersSection::class, ['postId' => $post->id])
        ->call('toggleAnswerLike', $answer->id)
        ->assertSessionMissing('status');
    $this->assertDatabaseHas('answer_likes', ['answer_id' => $answer->id, 'user_id' => $viewer->id]);
});

test('authors cannot like their own posts and suspended accounts cannot react', function () {
    $post = Post::factory()->create();
    $suspended = User::factory()->create(['suspended_until' => now()->addDay()]);

    $this->actingAs($post->author);
    Livewire::test(PostLike::class, ['postId' => $post->id, 'canLike' => true])
        ->call('toggle')
        ->assertForbidden();

    $this->actingAs($suspended);
    Livewire::test(PostActions::class, ['postId' => $post->id])
        ->call('toggleLike')
        ->assertForbidden();
    Livewire::test(AnswersSection::class, ['postId' => $post->id])
        ->call('publishAnswer')
        ->assertForbidden();

    $this->assertDatabaseCount('post_likes', 0);
});

test('unverified accounts can like and save without being able to publish', function () {
    $post = Post::factory()->create();
    $viewer = User::factory()->unverified()->create();

    $this->actingAs($viewer);

    Livewire::test(PostActions::class, ['postId' => $post->id])
        ->call('toggleLike')
        ->call('toggleBookmark')
        ->assertSee('Guardado');

    Livewire::test(PostLike::class, ['postId' => $post->id, 'canLike' => true])
        ->call('toggle')
        ->assertSet('liked', false);

    $this->assertDatabaseHas('bookmarks', ['post_id' => $post->id, 'user_id' => $viewer->id]);
});

test('answers can be published, liked, solved and deleted through Livewire', function () {
    $question = Post::factory()->create();
    $visitor = User::factory()->create();
    $draft = Answer::factory()->make();

    $this->actingAs($visitor);
    Livewire::test(AnswersSection::class, ['postId' => $question->id])
        ->set('composerOpen', true)
        ->set('document', json_encode($draft->document))
        ->call('publishAnswer')
        ->assertHasNoErrors()
        ->assertSet('document', '')
        ->assertSet('composerOpen', false)
        ->assertSessionMissing('status');

    $answer = Answer::sole();
    expect($answer->author_id)->toBe($visitor->id)
        ->and($question->author->notifications()->sole()->type)->toBe('answer');

    $liker = User::factory()->create();
    $this->actingAs($liker);
    Livewire::test(AnswersSection::class, ['postId' => $question->id])
        ->call('toggleAnswerLike', $answer->id)
        ->assertSessionMissing('status');
    expect(DB::table('answer_likes')->where('answer_id', $answer->id)->count())->toBe(1);

    $this->actingAs($question->author);
    Livewire::test(AnswersSection::class, ['postId' => $question->id])
        ->call('toggleSolution', $answer->id);
    $this->assertDatabaseHas('accepted_solutions', ['post_id' => $question->id, 'answer_id' => $answer->id]);
    expect($answer->author->notifications()->where('type', 'accepted')->exists())->toBeTrue();

    Livewire::test(AnswersSection::class, ['postId' => $question->id])
        ->call('toggleSolution', $answer->id);
    $this->assertDatabaseMissing('accepted_solutions', ['post_id' => $question->id]);

    $this->actingAs($visitor);
    Livewire::test(AnswersSection::class, ['postId' => $question->id, 'focusId' => $answer->id])
        ->call('deleteAnswer', $answer->id)
        ->assertRedirect(route('posts.show', $question));
    $this->assertSoftDeleted('answers', ['id' => $answer->id]);
});

test('comments and sub-answers are created and deleted through Livewire without flashing', function () {
    $contribution = Post::factory()->contribution()->create();
    $viewer = User::factory()->create();
    $this->actingAs($viewer);

    Livewire::test(CommentsSection::class, ['postId' => $contribution->id])
        ->set('composerOpen', true)
        ->set('body', 'Un comentario útil sobre el aporte.')
        ->call('publishComment')
        ->assertHasNoErrors()
        ->assertSet('body', '')
        ->assertSet('composerOpen', false)
        ->assertDispatched('comment-changed')
        ->assertSessionMissing('status');

    $comment = Comment::sole();
    expect($comment->answer_id)->toBeNull()
        ->and($contribution->author->notifications()->sole()->type)->toBe('comment');

    Livewire::test(CommentsSection::class, ['postId' => $contribution->id])
        ->call('startReply', $comment->id)
        ->set('body', 'Una respuesta que mantiene abierto el compositor.')
        ->call('publishReply', $comment->id)
        ->assertHasNoErrors()
        ->assertSet('body', '')
        ->assertSet('replyingTo', null)
        ->assertSet('expandedRepliesFor', $comment->id)
        ->assertDispatched('comment-changed');

    $answer = Answer::factory()->create();
    Livewire::test(CommentsSection::class, ['postId' => $answer->post_id, 'answerId' => $answer->id])
        ->set('body', 'Una aclaración sobre la respuesta.')
        ->call('publishComment')
        ->assertHasNoErrors()
        ->assertDispatched('comment-changed');

    $subAnswer = Comment::latest('id')->first();
    expect($subAnswer->answer_id)->toBe($answer->id)
        ->and($answer->author->notifications()->where('type', 'answer-comment')->exists())->toBeTrue();

    Livewire::test(CommentsSection::class, ['postId' => $contribution->id])
        ->call('deleteComment', $comment->id)
        ->assertDispatched('comment-changed')
        ->assertSessionMissing('status');
    $this->assertSoftDeleted('comments', ['id' => $comment->id]);
});

test('reporting through Livewire marks the content as reported and stays pending', function () {
    $post = Post::factory()->create();
    $reporter = User::factory()->create();
    $this->actingAs($reporter);

    Livewire::test(ReportButton::class, ['kind' => 'post', 'target' => $post->id])
        ->set('open', true)
        ->assertSee('Reportar')
        ->assertSee('report-form');

    Livewire::test(ReportButton::class, ['kind' => 'post', 'target' => $post->id])
        ->set('open', true)
        ->set('reason', 'spam')
        ->set('detail', 'Parece publicidad repetida.')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('open', false)
        ->assertSee('Reportado')
        ->assertSessionMissing('status');

    $this->assertDatabaseHas('reports', [
        'reporter_id' => $reporter->id,
        'target_type' => 'post',
        'target_id' => $post->id,
        'reason' => 'spam',
        'status' => 'pending',
    ]);

    Livewire::test(ReportButton::class, ['kind' => 'post', 'target' => $post->id])
        ->assertSee('Reportado');

    Livewire::test(ReportButton::class, ['kind' => 'post', 'target' => $post->id])
        ->set('reason', 'spam')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSee('Reportado');
    $this->assertDatabaseCount('reports', 1);
});

test('authors cannot report their own posts', function () {
    $post = Post::factory()->create();
    $this->actingAs($post->author);

    Livewire::test(ReportButton::class, ['kind' => 'post', 'target' => $post->id])
        ->assertDontSee('Reportar');

    $this->post(route('reports.store', ['post', $post->id]), [
        'reason' => 'spam',
    ])->assertForbidden();

    $this->assertDatabaseCount('reports', 0);
});

test('answer comments open inline through Livewire without navigating away', function () {
    $question = Post::factory()->create();
    $answer = Answer::factory()->for($question)->create();
    $other = Answer::factory()->for($question)->create();
    Comment::factory()->for($question)->for($answer->author, 'author')->create([
        'answer_id' => $answer->id,
        'body' => 'Comentario existente de la respuesta',
    ]);
    $visitor = User::factory()->create();
    $this->actingAs($visitor);

    Livewire::test(AnswersSection::class, ['postId' => $question->id])
        ->assertDontSee('Comentario existente de la respuesta')
        ->assertDontSee('id="comentarios-'.$answer->id.'"', escape: false)
        ->call('toggleComments', $answer->id)
        ->assertNoRedirect()
        ->assertSet('composerAnswerId', null)
        ->assertSee('Comentario existente de la respuesta')
        ->assertSee('id="comentarios-'.$answer->id.'"', escape: false)
        ->call('toggleComments', $answer->id)
        ->assertDontSee('Comentario existente de la respuesta')
        ->call('toggleComments', $other->id)
        ->assertNoRedirect()
        ->assertSet('composerAnswerId', $other->id)
        ->assertSee('Publicar comentario')
        ->assertSee('id="comentarios-'.$other->id.'"', escape: false);
});

test('question posts use the unified comments section', function () {
    $question = Post::factory()->create();
    $comment = Comment::factory()->for($question)->create([
        'is_answer' => true,
        'body' => 'Comentario marcado como respuesta.',
    ]);

    $this->get(route('posts.show', $question))->assertOk()
        ->assertSee('id="comentarios"', escape: false)
        ->assertDontSee('id="respuestas"', escape: false)
        ->assertSee('Comentario marcado como respuesta.')
        ->assertSee('Solución')
        ->assertSeeInOrder(['id="comment-'.$comment->id.'"', 'Solución'], escape: false);
});

test('home list marks the answers box green only for posts with marked answers and offers no inline like control', function () {
    $marked = Post::factory()->create();
    Comment::factory()->for($marked)->create(['is_answer' => true]);
    $unmarked = Post::factory()->create();
    Comment::factory()->for($unmarked)->create();
    $viewer = User::factory()->create();

    $this->actingAs($viewer)->get(route('home'))
        ->assertOk()
        ->assertSee('is-resolved', escape: false)
        ->assertDontSee('is-answered', escape: false)
        ->assertDontSee('post-list-like', escape: false)
        ->assertDontSee('wire:click="toggle"', escape: false);

    $this->get(route('posts.show', $marked))->assertOk()
        ->assertSee('wire:click="toggleLike"', escape: false);
});
