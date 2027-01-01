<?php

use App\Livewire\CommentsSection;
use App\Models\Answer;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Livewire\Livewire;

test('a second user answers and the author receives a private notification', function () {
    $post = Post::factory()->create();
    $author = $post->author;
    $visitor = User::factory()->create();
    $draft = Answer::factory()->make();

    $this->actingAs($visitor)->post(route('answers.store', $post), ['document' => json_encode($draft->document)])
        ->assertRedirectToRoute('answers.show', [$post, $answer = Answer::sole()])
        ->assertSessionHas('status', 'Se publicó la respuesta.');

    expect($answer->author_id)->toBe($visitor->id);
    expect($author->notifications()->sole()->type)->toBe('answer');
    $notification = $author->notifications()->sole();
    $notification->forceFill(['data' => array_diff_key($notification->data, ['actor_id' => true, 'post_title' => true])])->save();
    $this->get(route('notifications.index'))->assertOk()->assertDontSee('Tu pregunta recibió una respuesta.');
    $this->actingAs($author)->get(route('notifications.index'))
        ->assertOk()
        ->assertSeeText($visitor->name)
        ->assertSeeText($post->title)
        ->assertSeeText('comentó en');
});

test('the post author can mark several comments as answers including their own', function () {
    $post = Post::factory()->create();
    $author = $post->author;
    $other = Comment::factory()->for($post)->create();
    $self = Comment::factory()->for($post)->for($author, 'author')->create();
    $this->actingAs($author);

    Livewire::test(CommentsSection::class, ['postId' => $post->id])
        ->call('toggleAnswer', $other->id)
        ->call('toggleAnswer', $self->id)
        ->assertHasNoErrors();

    expect($other->fresh()->is_answer)->toBeTrue()
        ->and($self->fresh()->is_answer)->toBeTrue()
        ->and($author->notifications()->where('type', 'comment-answer')->exists())->toBeFalse();

    $this->get(route('posts.show', $post))->assertOk()->assertSee('Solución');
});

test('the solution endpoint rejects an answer from a different question', function () {
    $post = Post::factory()->create();
    $unrelated = Answer::factory()->create();

    $this->actingAs($post->author)->put(route('posts.solution', $post), ['answer_id' => $unrelated->id])->assertNotFound();

    $this->assertDatabaseCount('accepted_solutions', 0);
});

test('contributions reject formal answers and closed questions reject comments', function () {
    $contribution = Post::factory()->contribution()->create();
    $closed = Post::factory()->closed()->create();
    $draft = Answer::factory()->make();

    $this->actingAs($contribution->author)->post(route('answers.store', $contribution), ['document' => json_encode($draft->document)])->assertForbidden();
    $this->post(route('comments.store', $closed), ['body' => 'Este comentario no se puede publicar.'])->assertForbidden();

    $this->assertDatabaseCount('answers', 0);
    $this->assertDatabaseCount('comments', 0);
});

test('contributions cannot mark comments as answers', function () {
    $contribution = Post::factory()->contribution()->create();
    $author = $contribution->author;
    $comment = Comment::factory()->for($contribution)->create();

    $this->actingAs($author);

    Livewire::test(CommentsSection::class, ['postId' => $contribution->id])
        ->call('toggleAnswer', $comment->id)
        ->assertForbidden();

    expect($comment->fresh()->is_answer)->toBeFalse();
});

test('authors can choose closed participation when publishing and reopen their thread', function () {
    $author = User::factory()->create();
    $category = Category::factory()->create();
    $tag = Tag::factory()->create();

    $this->actingAs($author)->post(route('posts.store'), [
        'title' => 'Publicación con participación cerrada',
        'type' => Post::QUESTION,
        'category_id' => $category->id,
        'tag_names' => [$tag->name],
        'document' => json_encode(Post::factory()->make()->document),
        'participation' => 'closed',
    ])->assertRedirect();

    $post = Post::query()->where('title', 'Publicación con participación cerrada')->sole();
    expect($post->closed_at)->not->toBeNull();

    $this->actingAs($author)->patch(route('posts.participation', $post), ['participation' => 'open'])
        ->assertRedirect()
        ->assertSessionHas('status', 'La participación fue reabierta.');

    expect($post->fresh()->closed_at)->toBeNull();

    $this->delete(route('posts.destroy', $post), ['reason' => 'Eliminación solicitada por el autor.'])
        ->assertRedirectToRoute('home');

    $this->assertDatabaseMissing('posts', ['id' => $post->id]);
});

test('administrators can toggle participation and permanently delete a closed post with a reason', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $post = Post::factory()->closed()->create();

    $this->actingAs($administrator)->patch(route('posts.participation', $post), ['participation' => 'open'])
        ->assertRedirect();

    $this->actingAs($administrator)->delete(route('posts.destroy', $post), [])
        ->assertSessionHasErrors('reason');

    $this->delete(route('posts.destroy', $post), ['reason' => 'Eliminación solicitada por administración.'])
        ->assertRedirectToRoute('home');

    $this->assertDatabaseMissing('posts', ['id' => $post->id]);
});

test('guests see comment, like and save buttons that lead to login', function () {
    $post = Post::factory()->create();
    Comment::factory()->for($post)->create();

    $this->get(route('posts.show', $post))
        ->assertOk()
        ->assertSee('aria-label="Inicia sesión para comentar"', false)
        ->assertSee('aria-label="Inicia sesión para dar Me gusta"', false)
        ->assertSee('aria-label="Inicia sesión para guardar esta publicación"', false)
        ->assertSee('aria-label="Inicia sesión para responder"', false)
        ->assertSee('aria-label="Inicia sesión para reportar"', false)
        ->assertSee('href="'.route('login').'"', false)
        ->assertDontSee('wire:click="toggleLike"', false)
        ->assertDontSee('wire:click="toggleBookmark"', false);
});

test('unverified users see the comment button and are asked to verify before using it', function () {
    $user = User::factory()->unverified()->create();
    $post = Post::factory()->create();

    $this->actingAs($user)->get(route('posts.show', $post))
        ->assertOk()
        ->assertSee('data-verification-required', false)
        ->assertSeeText('Comentar');
});

test('unverified users see gated publishing, answering and reporting actions', function () {
    $user = User::factory()->unverified()->create();
    $post = Post::factory()->create();
    Answer::factory()->for($post)->create();
    Comment::factory()->for($post)->create();

    $this->actingAs($user)->get(route('home'))
        ->assertOk()
        ->assertSee('data-verification-required', false)
        ->assertSeeText('Publicar');

    $this->get(route('posts.show', $post))
        ->assertOk()
        ->assertSeeText('Responder')
        ->assertSeeText('Reportar')
        ->assertSee('data-verification-required', false);
});

test('comments render escaped inline code and safe links', function () {
    $post = Post::factory()->create();
    $visitor = User::factory()->create();

    $this->actingAs($visitor)->post(route('comments.store', $post), [
        'body' => 'Comprueba `<etiqueta>` en https://example.test/docs.',
    ])->assertRedirect()->assertSessionHas('status', 'Se publicó el comentario.');

    $this->get(route('posts.show', $post))->assertOk()
        ->assertSee('<code>&lt;etiqueta&gt;</code>', escape: false)
        ->assertSee('href="https://example.test/docs"', escape: false)
        ->assertDontSee('<etiqueta>', escape: false);
});

test('each post shows a single unified discussion area', function () {
    $question = Post::factory()->create();
    $answer = Answer::factory()->for($question)->create();
    $contribution = Post::factory()->contribution()->create();

    $this->get(route('posts.show', $question))->assertOk()
        ->assertSee('id="comentarios"', escape: false)
        ->assertDontSee('id="respuestas"', escape: false);
    $this->get(route('posts.show', $contribution))->assertOk()
        ->assertSee('id="comentarios"', escape: false)
        ->assertDontSee('id="respuestas"', escape: false);
    $this->get(route('answers.show', [$question, $answer]))->assertRedirect(route('posts.show', $question).'#comentarios');
});

test('likes and bookmarks are idempotent and bookmarks hide unavailable posts', function () {
    $post = Post::factory()->create();
    $visitor = User::factory()->create();

    $this->actingAs($post->author)->put(route('posts.like', $post))->assertForbidden();
    $this->actingAs($visitor)->put(route('posts.like', $post))->assertRedirect();
    $this->put(route('posts.like', $post))->assertRedirect();
    $this->put(route('posts.bookmark', $post))->assertRedirect();
    $this->put(route('posts.bookmark', $post))->assertRedirect();

    $this->assertDatabaseCount('post_likes', 1);
    $this->assertDatabaseCount('bookmarks', 1);
    expect($post->author->notifications()->where('type', 'like')->exists())->toBeFalse();
    $this->get(route('posts.saved'))->assertOk()->assertSee($post->title);
    $post->forceFill(['hidden_at' => now()])->save();
    $this->get(route('posts.saved'))->assertOk()->assertDontSee($post->title);
});

test('post likes do not create notifications', function () {
    $post = Post::factory()->create();
    $first = User::factory()->create();
    $second = User::factory()->create();

    $this->actingAs($first)->put(route('posts.like', $post))->assertRedirect();
    $this->actingAs($second)->put(route('posts.like', $post))->assertRedirect();

    $this->actingAs($post->author)->get(route('notifications.index'))
        ->assertOk()
        ->assertDontSee('les gustó tu publicación');
    expect($post->author->notifications()->where('type', 'like')->count())->toBe(0);
});

test('visiting a post marks its related notifications as read', function () {
    $post = Post::factory()->create();
    $visitor = User::factory()->create();

    $this->actingAs($visitor)->post(route('answers.store', $post), [
        'document' => json_encode(Answer::factory()->make()->document),
    ])->assertRedirect();

    $notification = $post->author->notifications()->sole();
    expect($notification->read_at)->toBeNull();

    $this->actingAs($post->author)->get(route('posts.show', $post))->assertOk();

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('saved publications are a private tab on the owner profile', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $post = Post::factory()->create();
    $post->bookmarks()->attach($owner);
    $likedPost = Post::factory()->create(['title' => 'Publicación marcada con Me gusta']);
    $likedPost->likes()->attach($owner);
    $profile = route('users.show', $owner->username);
    $saved = route('users.show', ['user' => $owner->username, 'tab' => 'saved']);
    $likes = route('account.edit', ['section' => 'me-gusta']);

    $this->get($profile)->assertOk()->assertDontSee('Guardados');
    $this->get($profile)->assertDontSee('Me gusta');
    $this->get($saved)->assertNotFound();
    $this->get($likes)->assertRedirectToRoute('login');
    $this->actingAs($otherUser)->get($profile)->assertOk()->assertDontSee('Guardados');
    $this->get($profile)->assertDontSee('Me gusta');
    $this->get($saved)->assertNotFound();
    $this->get($likes)->assertOk();

    $this->actingAs($owner)->get($profile)->assertOk()
        ->assertSee($saved)
        ->assertSee('Guardados <span>1</span>', escape: false)
        ->assertDontSee('Me gusta <span>1</span>', escape: false);
    $this->get($saved)->assertOk()->assertSee($post->title)->assertDontSee('Solo tú puedes ver esta lista.');
    $this->get($likes)->assertOk()->assertSee($likedPost->title)->assertDontSee('Solo tú puedes ver esta lista.');
});

test('guests see a follow profile button that leads to login', function () {
    $author = User::factory()->create();

    $this->get(route('users.show', $author->username))
        ->assertOk()
        ->assertSee('<a class="button primary icon-label" href="'.route('login').'">', false)
        ->assertSeeText('Seguir perfil');
});

test('users can follow profiles and receive new publication notifications', function () {
    $author = User::factory()->create();
    $follower = User::factory()->create();
    $category = Category::factory()->create();
    $tag = Tag::factory()->create();

    $this->actingAs($follower)->post(route('users.follow', $author))
        ->assertRedirect()->assertSessionHas('status', 'Ahora sigues a @'.$author->username.'.');

    $this->actingAs($follower)->get(route('users.show', $author->username))
        ->assertOk()->assertSeeText('Dejar de seguir')->assertSee('aria-label="Desactivar notificaciones"', false)->assertSeeText('1 seguidor');
    $this->get(route('account.edit', ['section' => 'siguiendo']))->assertOk()->assertSeeText($author->name);
    $this->actingAs($author)->get(route('account.edit', ['section' => 'seguidores']))->assertOk()->assertSeeText($follower->name);

    $this->actingAs($follower)->patch(route('users.follow-notifications', $author), ['enabled' => '0'])
        ->assertRedirect()->assertSessionHas('status', 'Desactivaste las notificaciones de @'.$author->username.'.');
    $this->patch(route('users.follow-notifications', $author), ['enabled' => '1'])
        ->assertRedirect()->assertSessionHas('status', 'Activaste las notificaciones de @'.$author->username.'.');

    $post = Post::factory()->make(['author_id' => $author->id]);
    $this->actingAs($author)->post(route('posts.store'), [
        'title' => $post->title,
        'type' => $post->type,
        'category_id' => $category->id,
        'tag_names' => [$tag->name],
        'document' => json_encode($post->document),
    ])->assertRedirect();

    $this->actingAs($follower)->get(route('notifications.index'))
        ->assertOk()
        ->assertSeeText($author->name)
        ->assertSeeText('publicó')
        ->assertSeeText($post->title);
    $this->get(route('users.show', $follower->username))
        ->assertOk()->assertSee('class="notification-badge"', false);

    $this->actingAs($follower)->delete(route('users.unfollow', $author))
        ->assertRedirect()->assertSessionHas('status', 'Dejaste de seguir a @'.$author->username.'.');
});

test('the inbox paginates visible notifications and counts unread items on other pages', function () {
    $user = User::factory()->create();
    $actor = User::factory()->create();
    foreach (range(1, 21) as $index) {
        $user->notifications()->create([
            'id' => fake()->uuid(), 'type' => 'restoration',
            'data' => ['actor_id' => $actor->id, 'reason' => 'Evento número '.$index.'.'],
            'created_at' => now()->subMinutes($index),
            'read_at' => $index === 21 ? null : now(),
        ]);
    }

    $this->actingAs($user)->get(route('notifications.index'))
        ->assertOk()->assertSeeText('Evento número 20.')->assertDontSeeText('Evento número 21.')
        ->assertSeeText('Las notificaciones nuevas');
    $this->get(route('notifications.index', ['page' => 2]))
        ->assertOk()->assertSeeText('Evento número 21.')->assertDontSeeText('Evento número 20.');
});

test('activity notifications become inaccessible after their answer is hidden', function () {
    $post = Post::factory()->create();
    $draft = Answer::factory()->make();
    $visitor = User::factory()->create();
    $this->actingAs($visitor)->post(route('answers.store', $post), ['document' => json_encode($draft->document)])->assertRedirect();
    $item = $post->author->notifications()->sole();

    Answer::sole()->forceFill(['hidden_at' => now()])->save();

    $this->actingAs($post->author)->get(route('notifications.index'))->assertOk()->assertDontSee('Tu pregunta recibió una respuesta.');
    $this->patch(route('notifications.read', $item))->assertNotFound();
});
