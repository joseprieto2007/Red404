<?php

use App\Models\Answer;
use App\Models\Post;
use App\Models\User;

test('a second user answers and the author receives a private notification', function () {
    $post = Post::factory()->create();
    $author = $post->author;
    $visitor = User::factory()->create();
    $draft = Answer::factory()->make();

    $this->actingAs($visitor)->post(route('answers.store', $post), ['document' => json_encode($draft->document)])
        ->assertRedirectToRoute('answers.show', [$post, $answer = Answer::sole()]);

    expect($answer->author_id)->toBe($visitor->id);
    expect($author->notifications()->sole()->type)->toBe('answer');
    $this->get(route('notifications.index'))->assertOk()->assertDontSee('Tu pregunta recibió una respuesta.');
    $this->actingAs($author)->get(route('notifications.index'))->assertOk()->assertSee('Tu pregunta recibió una respuesta.');
});

test('the question author can accept, replace and withdraw a solution including a self-answer', function () {
    $post = Post::factory()->create();
    $author = $post->author;
    $other = Answer::factory()->for($post)->create();
    $self = Answer::factory()->for($post)->for($author, 'author')->create();
    $url = route('posts.solution', $post);

    $this->actingAs($author)->put($url, ['answer_id' => $other->id])->assertRedirect();
    $this->get(route('posts.show', $post))->assertOk()->assertSeeInOrder(['Solución aceptada', $other->body_text, $self->body_text]);
    $this->put($url, ['answer_id' => $self->id])->assertRedirect();

    $this->assertDatabaseHas('accepted_solutions', ['post_id' => $post->id, 'answer_id' => $self->id]);
    $this->assertDatabaseCount('accepted_solutions', 1);
    $this->delete($url)->assertRedirect();
    $this->assertDatabaseCount('accepted_solutions', 0);
    expect($author->notifications()->exists())->toBeFalse();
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

test('comments render escaped inline code and safe links', function () {
    $answer = Answer::factory()->create();
    $visitor = User::factory()->create();

    $this->actingAs($visitor)->post(route('answers.comments.store', [$answer->post_id, $answer]), [
        'body' => 'Comprueba `<etiqueta>` en https://example.test/docs.',
    ])->assertRedirect();

    $this->get(route('answers.show', [$answer->post_id, $answer]))->assertOk()
        ->assertSee('<code>&lt;etiqueta&gt;</code>', escape: false)
        ->assertSee('href="https://example.test/docs"', escape: false)
        ->assertDontSee('<etiqueta>', escape: false);
});

test('each post shows a single unified response area', function () {
    $question = Post::factory()->create();
    $answer = Answer::factory()->for($question)->create();
    $contribution = Post::factory()->contribution()->create();

    $this->get(route('posts.show', $question))->assertOk()
        ->assertSee('id="respuestas"', escape: false)
        ->assertDontSee('id="comentarios"', escape: false);
    $this->get(route('posts.show', $contribution))->assertOk()
        ->assertSee('id="comentarios"', escape: false)
        ->assertDontSee('id="respuestas"', escape: false);
    $this->get(route('answers.show', [$question, $answer]))->assertOk()
        ->assertSee('id="respuestas"', escape: false)
        ->assertSee('id="comentarios"', escape: false);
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
    expect($post->author->notifications()->exists())->toBeFalse();
    $this->get(route('posts.saved'))->assertOk()->assertSee($post->title);
    $post->forceFill(['hidden_at' => now()])->save();
    $this->get(route('posts.saved'))->assertOk()->assertDontSee($post->title);
});

test('saved publications are a private tab on the owner profile', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $post = Post::factory()->create();
    $post->bookmarks()->attach($owner);
    $profile = route('users.show', $owner->username);
    $saved = route('users.show', ['user' => $owner->username, 'tab' => 'saved']);

    $this->get($profile)->assertOk()->assertDontSee('Guardados');
    $this->get($saved)->assertNotFound();
    $this->actingAs($otherUser)->get($profile)->assertOk()->assertDontSee('Guardados');
    $this->get($saved)->assertNotFound();

    $this->actingAs($owner)->get($profile)->assertOk()->assertSee($saved);
    $this->get($saved)->assertOk()->assertSee('Solo tú puedes ver esta lista.')->assertSee($post->title);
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
