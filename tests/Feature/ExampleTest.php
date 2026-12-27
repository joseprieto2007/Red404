<?php

use App\Models\Appeal;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\DB;

test('home renders a transparent header with guest links', function () {
    $this->get('/')
        ->assertOk()
        ->assertSeeText('Bienvenido a Red404')
        ->assertSee('site-header-home', escape: false)
        ->assertSeeText('Entrar')
        ->assertSeeText('Registrarme')
        ->assertSee('footer-binary-stage', escape: false)
        ->assertDontSee('site-footer-institutional', escape: false)
        ->assertDontSee('data-theme-control', escape: false)
        ->assertDontSee('header-notifications', escape: false);
});

test('home greets the signed-in user and shows only their avatar in the header', function () {
    $user = User::factory()->create(['name' => 'Alejandra Rivera']);

    $this->actingAs($user)->get(route('home'))
        ->assertOk()
        ->assertSeeText('¡Bienvenido de regreso, Alejandra Rivera!')
        ->assertSee('site-header-home', escape: false)
        ->assertSee('href="'.route('users.show', $user->username).'"', escape: false)
        ->assertDontSeeText('Entrar')
        ->assertDontSeeText('Registrarme')
        ->assertDontSee('data-theme-control', escape: false)
        ->assertDontSee('header-notifications', escape: false);
});

test('unverified accounts see the verification bar until their email is confirmed', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get(route('home'))
        ->assertOk()
        ->assertSee('email-verification-banner', escape: false)
        ->assertSeeText('Tu correo electrónico está pendiente de verificación.')
        ->assertSee('href="'.route('verification.notice').'"', escape: false);

    $user->forceFill(['email_verified_at' => now()])->save();

    $this->actingAs($user)->get(route('home'))
        ->assertOk()
        ->assertDontSee('email-verification-banner', escape: false);
});

test('accounts without profile photos show initials in profiles and publication authors', function () {
    $user = User::factory()->create(['name' => 'Grace Hopper', 'avatar_path' => null]);
    $post = Post::factory()->for($user, 'author')->create();

    $this->actingAs($user)->get(route('users.show', $user->username))
        ->assertOk()
        ->assertSeeText($user->initials())
        ->assertSee('--role-color: var(--ink)', escape: false);

    $this->get(route('posts.show', $post))
        ->assertOk()
        ->assertSeeText($user->initials())
        ->assertSee('--role-color: var(--ink)', escape: false);
});

test('login and register use the compact auth layout without the site header', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSeeInOrder(['class="auth-brand"', 'class="auth-shell"', 'class="auth-card"'], false)
        ->assertSee('auth-shell', false)
        ->assertSee('auth-card', false)
        ->assertDontSee('auth-aside', false)
        ->assertDontSee('site-header', false)
        ->assertDontSee('auth-social', false)
        ->assertSee('site-footer-minimal', false)
        ->assertSeeText('Iniciar sesión')
        ->assertDontSeeText('Entra para comentar')
        ->assertSeeText('Crear una cuenta');

    $this->get(route('register'))
        ->assertOk()
        ->assertSeeInOrder(['class="auth-brand"', 'class="auth-shell"', 'class="auth-card"'], false)
        ->assertSee('auth-shell', false)
        ->assertSee('auth-card', false)
        ->assertSee('auth-register-form', false)
        ->assertSee('auth-field-wide', false)
        ->assertDontSee('auth-shell-wide', false)
        ->assertDontSee('site-header', false)
        ->assertDontSee('auth-social', false)
        ->assertDontSee('footer-binary-stage', false)
        ->assertSee('site-footer-minimal', false)
        ->assertSeeText('Crear una cuenta')
        ->assertDontSeeText('Pregunta, responde y forma parte de la comunidad')
        ->assertSeeText('¿Ya tienes una cuenta?')
        ->assertSeeText('Iniciar sesión')
        ->assertSee('name="password_confirmation"', false);
});

test('interior pages render the institutional footer outside the main content', function () {
    $this->get('/ruta-interior-inexistente')
        ->assertNotFound()
        ->assertSee('site-footer-institutional', false)
        ->assertSee('footer-institutional-row', false)
        ->assertSeeText('Foro de programación en español');
});

test('the email verification notice stays inside the auth card with only a message', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get(route('verification.notice'))
        ->assertOk()
        ->assertSeeInOrder(['class="auth-brand"', 'class="auth-shell"', 'class="auth-card"'], false)
        ->assertSee('auth-shell', false)
        ->assertSee('auth-card', false)
        ->assertDontSee('auth-form', false)
        ->assertSee('action="'.route('verification.send').'"', false)
        ->assertSee('method="post"', false)
        ->assertDontSee('site-header', false)
        ->assertSeeText('Verifica tu correo electrónico')
        ->assertSeeText('Abre el enlace que enviamos a tu correo')
        ->assertSeeText('Reenviar correo de verificación')
        ->assertSeeText('Cámbialo desde tu cuenta');

    $this->actingAs($user)->post(route('verification.send'))
        ->assertRedirect()
        ->assertSessionHas('status');

    $user->forceFill(['email_verified_at' => now()])->save();

    $this->actingAs($user)->get(route('verification.notice'))
        ->assertOk()
        ->assertSee('auth-card', false)
        ->assertDontSee('<form', false)
        ->assertDontSee('<input', false)
        ->assertSeeText('Tu correo ya está verificado');
});

test('password confirmation omits the site header', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('password.confirm'))
        ->assertOk()
        ->assertDontSee('site-header', false)
        ->assertSeeText('Confirmar contraseña');
});

test('guest recovery screens also omit the site header', function () {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertDontSee('site-header', false)
        ->assertSee('auth-card', false);
});

test('other screens keep the site header', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('site-header', escape: false)
        ->assertSee('site-header-home', escape: false)
        ->assertSeeText('Entrar')
        ->assertSeeText('Registrarme');
});

test('profiles highlight administrator roles and keep regular roles neutral', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $member = User::factory()->create();

    $this->get(route('users.show', $administrator->username))
        ->assertOk()
        ->assertSee('class="profile-role role-administrator"', false)
        ->assertSeeText('Administrador');

    $this->get(route('users.show', $member->username))
        ->assertOk()
        ->assertSee('class="profile-role"', false)
        ->assertSeeText('Usuario');
});

test('an own profile links to account settings with an edit button', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($user)->get(route('users.show', $user->username))
        ->assertOk()
        ->assertSeeText('Más opciones del perfil')
        ->assertSeeText('Crear publicación')
        ->assertSeeText('Cerrar sesión')
        ->assertSee('action="'.route('logout').'"', escape: false)
        ->assertSee('href="'.route('account.edit').'"', escape: false);

    $this->actingAs($user)->get(route('users.show', $other->username))
        ->assertOk()
        ->assertDontSeeText('Más opciones del perfil')
        ->assertDontSeeText('Crear publicación')
        ->assertDontSeeText('Cerrar sesión');
});

test('status messages render as a floating auto-dismissing toast', function () {
    $this->withSession(['status' => 'Se retiró la publicación.'])
        ->get(route('home'))
        ->assertOk()
        ->assertSee('class="toast-region"', escape: false)
        ->assertSee('class="toast toast-success"', escape: false)
        ->assertSee('data-toast', escape: false)
        ->assertSee('Se retiró la publicación.');
});

test('validation messages render as a floating auto-dismissing toast', function () {
    $this->followingRedirects()
        ->from(route('login'))
        ->post(route('login'), ['email' => 'persona@example.test', 'password' => 'incorrecta'])
        ->assertOk()
        ->assertSee('class="toast-region"', escape: false)
        ->assertSee('class="toast toast-error"', escape: false)
        ->assertSee('data-toast', escape: false)
        ->assertSeeText('Revisa los siguientes datos:');
});

test('disabled accounts see a centered account status screen after login', function () {
    $user = User::factory()->create([
        'email' => 'blocked@example.test',
        'password' => bcrypt('password'),
        'disabled_at' => now(),
    ]);

    DB::table('moderation_actions')->insert([
        'actor_id' => null,
        'target_type' => 'user',
        'target_id' => $user->id,
        'action' => 'disable',
        'reason' => 'Incumplimiento de las normas.',
        'created_at' => now(),
    ]);

    $this->from(route('login'))
        ->post(route('login'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirectToRoute('account.status');

    $this->get(route('account.status'))
        ->assertOk()
        ->assertSeeInOrder(['class="auth-shell account-status-shell"', 'class="auth-card account-status-card"'], false)
        ->assertSeeText('Cuenta bloqueada')
        ->assertSeeText('Incumplimiento de las normas.');
});

test('suspended accounts see the end time and reason after login', function () {
    $until = now()->addHours(12)->startOfMinute();
    $user = User::factory()->create([
        'email' => 'suspended@example.test',
        'password' => bcrypt('password'),
        'suspended_until' => $until,
    ]);

    DB::table('moderation_actions')->insert([
        'actor_id' => null,
        'target_type' => 'user',
        'target_id' => $user->id,
        'action' => 'suspend',
        'reason' => 'Comportamiento inapropiado.',
        'created_at' => now(),
    ]);

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirectToRoute('account.status');

    $this->get(route('account.status'))
        ->assertOk()
        ->assertSeeText('Cuenta suspendida temporalmente')
        ->assertSeeText('La suspensión termina el '.$until->format('d/m/Y H:i').'.')
        ->assertSeeText('Comportamiento inapropiado.');
});

test('blocked accounts can submit an appeal from the account status screen', function () {
    $user = User::factory()->create([
        'email' => 'appeal@example.test',
        'password' => bcrypt('password'),
        'disabled_at' => now(),
    ]);

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirectToRoute('account.status');

    $this->get(route('account.status'))
        ->assertSeeText('Apelar')
        ->assertSee('name="reason"', false)
        ->assertSee('Enviar apelación', false);

    $this->post(route('account.appeal'), ['reason' => 'Considero que el bloqueo fue un error.'])
        ->assertRedirectToRoute('account.status');

    $this->assertDatabaseHas('appeals', [
        'user_id' => $user->id,
        'status' => Appeal::STATUS_PENDING,
        'reason' => 'Considero que el bloqueo fue un error.',
    ]);

    $this->post(route('account.appeal'), ['reason' => 'Segundo intento.'])
        ->assertRedirectToRoute('account.status');

    expect(Appeal::query()->where('user_id', $user->id)->count())->toBe(1);
});

test('a rejected appeal shows its resolution and cannot be submitted again', function () {
    $user = User::factory()->create([
        'email' => 'rejected-appeal@example.test',
        'password' => bcrypt('password'),
        'disabled_at' => now(),
    ]);
    Appeal::create([
        'user_id' => $user->id,
        'status' => Appeal::STATUS_REJECTED,
        'reason' => 'Solicito revisar el bloqueo.',
        'resolution' => 'La decisión se mantiene por incumplimiento reiterado.',
        'reviewed_at' => now(),
    ]);

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirectToRoute('account.status');

    $this->get(route('account.status'))
        ->assertSeeText('Respuesta a tu apelación:')
        ->assertSeeText('La decisión se mantiene por incumplimiento reiterado.')
        ->assertDontSeeText('Apelar')
        ->assertDontSee('name="reason"', false);
});

test('unknown routes show the branded page with a link home', function () {
    foreach (['/pagina-inexistente-red404', '/foro/test', '/test', '/up'] as $path) {
        $this->get($path)
            ->assertNotFound()
            ->assertSeeText('Página no encontrada')
            ->assertSeeText('Volver al inicio')
            ->assertSee('href="'.route('home').'"', escape: false);
    }
});
