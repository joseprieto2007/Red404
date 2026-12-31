<?php

use App\Actions\ForumNotifications;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

test('small avatars use a versioned thumbnail without changing the full image', function () {
    Storage::fake('local');
    $user = User::factory()->create(['avatar_path' => 'avatars/portrait.png']);
    $image = imagecreatetruecolor(200, 200);
    ob_start();
    imagepng($image, null, 0);
    $original = ob_get_clean();
    Storage::disk('local')->put($user->avatar_path, $original);

    $small = $this->get($user->avatarUrl(true))->assertOk()->assertHeader('Cache-Control', 'max-age=86400, private');

    expect(getimagesizefromstring($small->streamedContent())[0])->toBe(96);
    $this->get($user->avatarUrl())->assertStreamedContent($original);
    $this->get(route('users.avatar', ['user' => $user->username, 'v' => 'old', 'size' => 'small']))
        ->assertHeader('Cache-Control', 'no-cache, private');
})->skip(! extension_loaded('gd'), 'Requires GD');

test('registration assigns the default role and sends verification', function () {
    Notification::fake();

    $response = $this->post(route('register'), [
        'username' => 'Ada_DEV',
        'name' => 'Ada',
        'email' => 'ADA@example.com',
        'password' => 'my registration password!',
        'password_confirmation' => 'my registration password!',
        'role' => User::ROLE_ADMINISTRATOR,
    ]);

    $response->assertRedirectToRoute('verification.notice');
    $user = User::where('username', 'ada_dev')->sole();
    $this->assertAuthenticatedAs($user);
    expect($user->email)->toBe('ada@example.com')
        ->and($user->role)->toBe(User::ROLE_USER)
        ->and($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, VerifyEmail::class);
});

test('registration rejects passwords shorter than ten characters', function () {
    $this->post(route('register'), [
        'username' => 'shortpass',
        'name' => 'Ada',
        'email' => 'shortpass@example.com',
        'password' => '123456789',
        'password_confirmation' => '123456789',
    ])->assertSessionHasErrors('password');

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'shortpass@example.com']);
});

test('registration rejects a case variant of an existing username in Spanish', function () {
    User::factory()->create(['username' => 'adal']);

    $this->post(route('register'), [
        'username' => 'ADAL',
        'name' => 'Ada',
        'email' => 'other@example.com',
        'password' => 'my registration password!',
        'password_confirmation' => 'my registration password!',
    ])->assertSessionHasErrors(['username' => 'Este valor de nombre de usuario ya se utiliza.']);

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'other@example.com']);
});

test('public names accept the reference length and reject longer names', function () {
    $referenceName = 'Dr. Alex Runolfsdottir';

    $this->post(route('register'), [
        'username' => 'alexanne',
        'name' => $referenceName,
        'email' => 'alexanne@example.com',
        'password' => 'my registration password!',
        'password_confirmation' => 'my registration password!',
    ])->assertRedirectToRoute('verification.notice');

    $user = User::where('username', 'alexanne')->firstOrFail();

    $this->actingAs($user)->patch(route('account.profile'), [
        'name' => $referenceName.'x',
    ])->assertSessionHasErrors('name');

    expect($user->fresh()->name)->toBe($referenceName);
});

test('the signed email link activates the matching account', function () {
    $user = User::factory()->unverified()->create();
    $link = URL::temporarySignedRoute('verification.verify', now()->addMinute(), [
        'id' => $user->id,
        'hash' => sha1($user->email),
    ]);

    $this->actingAs($user)->get($link)->assertRedirectToRoute('home');

    expect($user->fresh()->isActive())->toBeTrue();
});

test('a password reset link is sent to an enabled account', function () {
    $user = User::factory()->create();
    Notification::fake();

    $this->from(route('password.request'))->post(route('password.email'), ['email' => $user->email])
        ->assertRedirectToRoute('password.request')
        ->assertSessionHas('status');

    Notification::assertSentTo($user, ResetPassword::class);
});

test('a disabled account is signed out when it next uses the web session', function () {
    $user = User::factory()->create(['disabled_at' => now()]);

    $this->actingAs($user)->get(route('account.edit'))->assertRedirectToRoute('login');

    $this->assertGuest();
});

test('account settings show only the form for the selected section', function () {
    $this->actingAs(User::factory()->create());
    $sections = [
        'perfil' => 'account.profile',
        'correo' => 'account.email',
        'contrasena' => 'account.password',
        'sesiones' => 'account.sessions',
        'eliminar-cuenta' => 'account.destroy',
    ];

    foreach ($sections as $section => $action) {
        $url = $section === 'perfil' ? route('account.edit') : route('account.edit', ['section' => $section]);
        $response = $this->get($url)->assertOk()
            ->assertSee('action="'.route($action).'"', escape: false);

        foreach (array_diff($sections, [$action]) as $otherAction) {
            $response->assertDontSee('action="'.route($otherAction).'"', escape: false);
        }
    }

    $this->get(route('account.edit', ['section' => 'desconocida']))->assertNotFound();
});

test('the profile photo picker shows initials and saves the chosen image automatically', function () {
    Storage::fake('local');
    $user = User::factory()->create(['name' => 'Grace Hopper']);

    $this->actingAs($user)->get(route('account.edit'))
        ->assertOk()
        ->assertSee('action="'.route('account.avatar').'"', escape: false)
        ->assertSee('data-avatar-form', escape: false)
        ->assertSee('data-avatar-input', escape: false)
        ->assertSee('data-avatar-preview', escape: false)
        ->assertSeeText($user->initials())
        ->assertSee('data-autosize', escape: false);

    $this->actingAs($user)->patchJson(route('account.avatar'), [
        'avatar' => UploadedFile::fake()->image('retrato.png', 256, 256),
    ])->assertOk()->assertJsonStructure(['url']);

    $user->refresh();
    $path = $user->avatar_path;
    expect($path)->not->toBeNull();
    Storage::disk('local')->assertExists($path);

    $this->actingAs($user)->get(route('account.edit'))
        ->assertOk()
        ->assertSee(route('users.avatar', $user->username), escape: false)
        ->assertDontSeeText($user->initials());
});

test('changing the profile photo replaces the previous file and rejects invalid images', function () {
    Storage::fake('local');
    $user = User::factory()->create(['avatar_path' => 'avatars/anterior.png']);
    Storage::disk('local')->put('avatars/anterior.png', 'anterior');

    $this->actingAs($user)->patchJson(route('account.avatar'), [
        'avatar' => UploadedFile::fake()->create('nota.txt', 1, 'text/plain'),
    ])->assertUnprocessable()->assertJsonValidationErrors('avatar');

    expect($user->fresh()->avatar_path)->toBe('avatars/anterior.png');

    $this->actingAs($user)->patchJson(route('account.avatar'), [
        'avatar' => UploadedFile::fake()->image('nueva.png', 200, 200),
    ])->assertOk();

    expect($user->fresh()->avatar_path)->not->toBe('avatars/anterior.png');
    Storage::disk('local')->assertMissing('avatars/anterior.png');
    Storage::disk('local')->assertExists($user->fresh()->avatar_path);
});

test('guests cannot change the profile photo', function () {
    $this->patchJson(route('account.avatar'), ['avatar' => 'archivo'])->assertUnauthorized();
});

test('the account bio is a plain auto-resizing textarea like post comments', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('account.edit'))
        ->assertOk()
        ->assertSee('<textarea id="bio" name="bio" maxlength="1000" rows="3" data-autosize>', escape: false);
});

test('account settings omit logout and profile links from the edit section', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('account.edit'))
        ->assertOk()
        ->assertDontSee('action="'.route('logout').'"', false)
        ->assertDontSeeText('Cerrar sesión')
        ->assertDontSeeText('Ver perfil')
        ->assertDontSeeText('Guardados');
});

test('the profile bio is secondary text and collapses long descriptions behind read more', function () {
    $short = User::factory()->create(['bio' => 'Descripción breve.']);
    $this->get(route('users.show', $short->username))
        ->assertOk()
        ->assertSee('Descripción breve.')
        ->assertSee('hidden>Leer más', false);

    $longBio = str_repeat('palabra ', 40);
    $long = User::factory()->create(['bio' => $longBio]);
    $this->get(route('users.show', $long->username))
        ->assertOk()
        ->assertSee('data-bio-toggle', false)
        ->assertSee('aria-controls="profile-bio-text"', false)
        ->assertSeeText($longBio);
});

test('account settings include appearance options for the interface theme', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('account.edit', ['section' => 'apariencia']))
        ->assertOk()
        ->assertSeeText('Apariencia')
        ->assertSee('data-theme-option', escape: false)
        ->assertSee('value="light"', escape: false)
        ->assertSee('value="dark"', escape: false)
        ->assertSee('value="system"', escape: false)
        ->assertDontSee('action="'.route('account.profile').'"', escape: false);
});

test('a public profile links to its fixed username without exposing the email', function () {
    $user = User::factory()->create(['username' => 'grace', 'name' => 'Grace <Hopper>']);

    $this->get(route('users.show', $user->username))
        ->assertOk()
        ->assertSee('Grace <Hopper>')
        ->assertSee('/users/grace')
        ->assertDontSee($user->email)
        ->assertDontSee('Grace <Hopper>', escape: false);
});

test('the own profile avatar links to profile customization and is not draggable', function () {
    $user = User::factory()->create(['username' => 'joseprieto']);

    $this->actingAs($user)->get(route('users.show', $user->username))
        ->assertOk()
        ->assertSee('href="'.route('account.edit').'"', false)
        ->assertSee('aria-label="Personalizar perfil"', false)
        ->assertSee('draggable="false"', false)
        ->assertSee('avatar-picker-edit', false);
});

test('comments and solutions are available from account activity instead of the public profile tabs', function () {
    $user = User::factory()->create();
    $post = Post::factory()->create();
    Comment::factory()->for($post)->for($user, 'author')->create(['body' => 'Comentario visible']);
    Comment::factory()->for($post)->for($user, 'author')->create(['body' => 'Solución visible', 'is_answer' => true]);

    $this->get(route('users.show', $user->username))
        ->assertOk()
        ->assertDontSeeText('Comentarios')
        ->assertDontSeeText('Soluciones');

    $this->actingAs($user)->get(route('account.edit', ['section' => 'comentarios']))
        ->assertOk()
        ->assertSeeText('Tus comentarios')
        ->assertSeeText('Comentario visible')
        ->assertSeeText('Solución visible')
        ->assertSeeText('Solución aceptada');

    $this->get(route('account.edit', ['section' => 'soluciones']))->assertNotFound();
});

test('a public profile renders compact external links with the GitHub mark', function () {
    $user = User::factory()->create([
        'github_url' => 'https://github.com/grace',
        'website_url' => 'https://example.test/grace',
    ]);

    $this->get(route('users.show', $user->username))
        ->assertOk()
        ->assertSee('class="profile-link icon-label" href="https://github.com/grace"', false)
        ->assertSee('class="profile-link icon-label" href="https://example.test/grace"', false)
        ->assertSee('<g transform="scale(1.5)" fill="currentColor" stroke="none">', false)
        ->assertSeeText('GitHub')
        ->assertSeeText('Sitio web');
});

test('the final active administrator cannot delete their account', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);

    $this->actingAs($administrator)->delete(route('account.destroy'), ['password' => 'password'])
        ->assertSessionHasErrors(['account' => 'Debe quedar al menos un administrador activo.']);

    $this->assertModelExists($administrator);
});

test('changing an email resets verification and sends another verification link', function () {
    $user = User::factory()->create();
    Notification::fake();

    $this->actingAs($user)->patch(route('account.email'), ['email' => 'new@example.com', 'password' => 'password'])
        ->assertRedirectToRoute('verification.notice');

    $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => 'new@example.com', 'email_verified_at' => null]);
    Notification::assertSentTo($user, VerifyEmail::class);
});

test('a recovery email is rendered in Spanish by the array mailer', function () {
    $user = User::factory()->create();

    $this->from(route('password.request'))->post(route('password.email'), ['email' => $user->email])
        ->assertRedirectToRoute('password.request');

    $message = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
    expect($message->getSubject())->toBe('Restablece tu contraseña en Red404');
    expect($message->getHtmlBody())->toContain('Restablecer contraseña', '/reset-password/');
    expect($message->getTextBody())->toContain('Recibimos una solicitud', '/reset-password/');
});

test('the reset form invalidates the used token and existing sessions', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);
    DB::table('sessions')->insert([
        'id' => 'prior-test-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp,
    ]);
    $password = 'different test password';

    $this->post(route('password.update'), [
        'token' => $token, 'email' => $user->email, 'password' => $password, 'password_confirmation' => $password,
    ])->assertRedirectToRoute('login')->assertSessionHasNoErrors();

    expect(Hash::check($password, $user->fresh()->password))->toBeTrue();
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    $this->assertDatabaseMissing('sessions', ['id' => 'prior-test-session']);
});

test('deleting an account anonymizes retained contributions and removes private activity', function () {
    $post = Post::factory()->create();
    $actor = User::factory()->create();
    $owner = $post->author;
    $post->bookmarks()->attach($owner);
    app(ForumNotifications::class)->send($owner, $actor, 'comment', $post);

    $this->actingAs($owner)->delete(route('account.destroy'), ['password' => 'password'])->assertRedirectToRoute('home');

    $this->assertGuest();
    $this->assertModelMissing($owner);
    $this->assertDatabaseHas('posts', ['id' => $post->id, 'author_id' => null]);
    $this->assertDatabaseMissing('bookmarks', ['user_id' => $owner->id]);
    $this->assertDatabaseMissing('notifications', ['notifiable_id' => $owner->id]);
    $this->get(route('posts.show', $post))->assertOk()->assertSee('Cuenta eliminada');
});
