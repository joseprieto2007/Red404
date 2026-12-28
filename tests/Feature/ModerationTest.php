<?php

use App\Actions\SyncMetricBadges;
use App\Actions\SyncRoleBadges;
use App\Models\Answer;
use App\Models\Appeal;
use App\Models\Badge;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Role;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

test('moderation navigation shows resource counts and clears new history after opening it', function () {
    $moderator = User::factory()->create(['role' => User::ROLE_MODERATOR]);
    $reporter = User::factory()->create();
    $post = Post::factory()->for($reporter, 'author')->create();

    $this->actingAs($reporter)->post(route('reports.store', ['post', $post->id]), ['reason' => 'spam']);
    DB::table('moderation_actions')->insert([
        'actor_id' => $moderator->id,
        'target_type' => 'post',
        'target_id' => $post->id,
        'action' => 'hide',
        'reason' => 'Revisión pendiente.',
        'created_at' => now(),
    ]);

    $response = $this->actingAs($moderator)->withSession([
        'auth.password_confirmed_at' => now()->timestamp,
        'admin.history_seen_at.'.$moderator->id => now()->subMinute()->toDateTimeString(),
    ])->get(route('admin.posts'));

    $response->assertOk()
        ->assertDontSee('Publicaciones <span class="admin-nav-count">', false)
        ->assertDontSee('Cuentas <span class="admin-nav-count">', false)
        ->assertSee('class="admin-nav-count">1</span>', false);

    $this->get(route('admin.history'))
        ->assertOk()
        ->assertDontSee('Historial <span class="admin-nav-count">', false);
});

test('the appeals navigation count includes only pending appeals', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $appellant = User::factory()->create();
    $appealId = DB::table('appeals')->insertGetId([
        'user_id' => $appellant->id,
        'status' => 'pending',
        'reason' => 'Solicito revisar la suspensión.',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $session = ['auth.password_confirmed_at' => now()->timestamp];

    $this->actingAs($administrator)->withSession($session)->get(route('admin.posts'))
        ->assertSee('class="admin-nav-count">1</span>', false);

    DB::table('appeals')->where('id', $appealId)->update([
        'status' => 'accepted',
        'reviewed_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($administrator)->withSession($session)->get(route('admin.posts'))
        ->assertDontSee('class="admin-nav-count"', false);
});

test('a duplicate report remains pending without hiding content and staff can dismiss it', function () {
    $post = Post::factory()->create();
    $reporter = User::factory()->create(['username' => 'reporter-hidden']);
    $moderator = User::factory()->create(['role' => User::ROLE_MODERATOR]);
    $target = route('reports.store', ['post', $post->id]);

    $this->actingAs($reporter)->post($target, ['reason' => 'duplicate', 'detail' => 'Repite otra pregunta.'])->assertRedirect();
    $this->post($target, ['reason' => 'spam'])->assertRedirect()->assertSessionHas('status', 'Ya tienes un reporte pendiente sobre este contenido.');
    $this->assertDatabaseCount('reports', 1);
    expect($post->fresh()->isVisible())->toBeTrue();

    $report = DB::table('reports')->sole();
    $this->actingAs($moderator)->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->get(route('admin.reports'))->assertOk()->assertSee('reporter-hidden')->assertSeeText('Gestionar');
    $this->get(route('admin.reports.show', $report->id))
        ->assertOk()
        ->assertSee('class="admin-target-grid"', false)
        ->assertSee('Gestión del reporte');
    $this->patch(route('admin.reports.review', $report->id), ['status' => 'dismissed', 'resolution' => 'Las preguntas son distintas.'])->assertRedirect();
    $this->assertDatabaseHas('reports', ['id' => $report->id, 'reviewer_id' => $moderator->id, 'status' => 'dismissed', 'pending_slot' => null]);
    $this->assertDatabaseHas('moderation_actions', ['actor_id' => $moderator->id, 'target_type' => 'report', 'action' => 'dismissed']);
});

test('staff can apply bulk moderation actions to selected posts and reports', function () {
    $moderator = User::factory()->create(['role' => User::ROLE_MODERATOR]);
    $firstPost = Post::factory()->create();
    $secondPost = Post::factory()->create();
    $session = ['auth.password_confirmed_at' => now()->timestamp];

    $this->actingAs($moderator)->withSession($session)
        ->patch(route('admin.posts.bulk'), [
            'selected' => [$firstPost->id, $secondPost->id],
            'action' => 'hide',
            'reason' => 'Revisión masiva de contenido.',
        ])->assertRedirect();

    expect($firstPost->fresh()->hidden_at)->not->toBeNull()
        ->and($secondPost->fresh()->hidden_at)->not->toBeNull();

    $reporter = User::factory()->create();
    $thirdPost = Post::factory()->create();
    $fourthPost = Post::factory()->create();
    foreach ([$thirdPost, $fourthPost] as $post) {
        $this->actingAs($reporter)->post(route('reports.store', ['post', $post->id]), ['reason' => 'spam']);
    }
    $reportIds = DB::table('reports')->whereIn('target_id', [$thirdPost->id, $fourthPost->id])->pluck('id')->all();

    $this->actingAs($moderator)->withSession($session)
        ->patch(route('admin.reports.bulk'), [
            'selected' => $reportIds,
            'action' => 'dismissed',
            'reason' => 'Revisión masiva completada.',
        ])->assertRedirect();

    expect(DB::table('reports')->whereIn('id', $reportIds)->where('status', 'dismissed')->count())->toBe(2);
});

test('administrators can pin visible posts for a selected duration', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $moderator = User::factory()->create(['role' => User::ROLE_MODERATOR]);
    $post = Post::factory()->create();
    $session = ['auth.password_confirmed_at' => now()->timestamp];

    $this->actingAs($administrator)->withSession($session)
        ->patch(route('admin.posts.pin', $post), ['duration' => '72'])
        ->assertRedirect();

    expect($post->fresh()->pinned_until)->not->toBeNull()
        ->and($post->fresh()->pin_duration_hours)->toBe(72)
        ->and($post->fresh()->pinned_until->isFuture())->toBeTrue();

    $this->actingAs($administrator)->get(route('home'))
        ->assertOk()
        ->assertSee('data-pin-open="#pin-dialog-'.$post->id.'"', false);

    $this->actingAs($moderator)->withSession($session)
        ->patch(route('admin.posts.pin', $post), ['duration' => '72'])
        ->assertForbidden();
});

test('administrators can pin visible posts for a custom duration', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $post = Post::factory()->create();

    $this->actingAs($administrator)->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->patch(route('admin.posts.pin', $post), [
            'duration' => 'custom',
            'custom_duration' => 240,
        ])->assertRedirect();

    expect($post->fresh()->pin_duration_hours)->toBe(240);
});
test('even a staff author cannot see the reporter or review their own content report', function () {
    $moderator = User::factory()->create(['role' => User::ROLE_MODERATOR]);
    $post = Post::factory()->for($moderator, 'author')->create();
    $reporter = User::factory()->create(['username' => 'private-reporter']);
    $this->actingAs($reporter)->post(route('reports.store', ['post', $post->id]), ['reason' => 'other'])->assertRedirect();
    $report = DB::table('reports')->sole();

    $this->actingAs($moderator)->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->get(route('admin.reports'))->assertOk()->assertDontSee('private-reporter');
    $this->patch(route('admin.reports.review', $report->id), ['status' => 'resolved', 'resolution' => 'Intento de revisión propia.'])->assertNotFound();

    $this->assertDatabaseHas('reports', ['id' => $report->id, 'status' => 'pending', 'reviewer_id' => null]);
});

test('hiding an accepted answer clears the solution and records the action', function () {
    $answer = Answer::factory()->create();
    $post = $answer->post;
    $moderator = User::factory()->create(['role' => User::ROLE_MODERATOR]);
    $this->actingAs($post->author)->put(route('posts.solution', $post), ['answer_id' => $answer->id])->assertRedirect();

    $this->actingAs($moderator)->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->patch(route('admin.target.change', ['answer', $answer->id]), ['action' => 'hide', 'reason' => 'Incumple las normas de participación.'])->assertRedirect();

    $this->assertDatabaseCount('accepted_solutions', 0);
    $this->assertDatabaseHas('moderation_actions', ['actor_id' => $moderator->id, 'target_id' => $answer->id, 'action' => 'hide']);
    $this->get(route('answers.show', [$post, $answer]))->assertNotFound();
    $this->get(route('posts.show', $post))->assertOk()->assertDontSee('Solución aceptada');
    $this->actingAs($answer->author)->get(route('notifications.index'))->assertOk()->assertSee('retiró contenido')->assertDontSee('fue marcada como solución');
});

test('moderation requires a staff role and a recent password confirmation', function () {
    $moderator = User::factory()->create(['role' => User::ROLE_MODERATOR]);
    $visitor = User::factory()->create();

    $this->actingAs($visitor)->get(route('admin.reports'))->assertForbidden();
    $this->actingAs($moderator)->get(route('admin.reports'))->assertRedirectToRoute('password.confirm');
    $this->post(route('password.confirm'), ['password' => 'password'])->assertRedirectToRoute('admin.reports');
    $this->get(route('admin.reports'))->assertOk();
});

test('moderation navigation uses the shared tab style and marks the current section', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $session = ['auth.password_confirmed_at' => now()->timestamp];

    $this->actingAs($administrator)->withSession($session)
        ->get(route('admin.reports'))
        ->assertOk()
        ->assertSee('class="admin-nav profile-tabs"', false)
        ->assertSee('aria-current="page"', false);

    $this->actingAs($administrator)->withSession($session)
        ->get(route('admin.catalog.index', 'categories'))
        ->assertOk()
        ->assertSee('Categorías</a>', false)
        ->assertSee('aria-current="page"', false);

    $this->actingAs($administrator)->withSession($session)
        ->get(route('admin.users.edit', User::factory()->create()))
        ->assertOk()
        ->assertSee('href="'.route('admin.users').'"', false)
        ->assertSee('aria-current="page"', false);

    $post = Post::factory()->create();

    $this->actingAs($administrator)->withSession($session)
        ->get(route('admin.target', ['post', $post->id]))
        ->assertOk()
        ->assertSee('class="admin-target-layout"', false)
        ->assertSee('class="admin-target-preview"', false)
        ->assertSee('href="'.route('admin.posts').'"', false)
        ->assertSee('aria-current="page"', false);
});

test('a moderator can temporarily suspend a regular user but cannot grant roles or sanction peers', function () {
    $moderator = User::factory()->create(['role' => User::ROLE_MODERATOR]);
    $peer = User::factory()->create(['role' => User::ROLE_MODERATOR]);
    $regular = User::factory()->create();
    $this->freezeTime();
    $this->actingAs($moderator)->withSession(['auth.password_confirmed_at' => now()->timestamp]);

    $this->patch(route('admin.users.update', $peer), ['action' => 'suspend', 'reason' => 'Prueba', 'hours' => 2])->assertForbidden();
    $this->patch(route('admin.users.update', $regular), ['action' => 'role', 'reason' => 'Prueba', 'role' => User::ROLE_ADMINISTRATOR])->assertForbidden();
    $this->patch(route('admin.users.update', $regular), ['action' => 'suspend', 'reason' => 'Incidencia confirmada', 'hours' => 2])->assertRedirect();

    expect($regular->fresh()->isActive())->toBeFalse();
    $this->travel(3)->hours();
    expect($regular->fresh()->isActive())->toBeTrue();
    $this->assertDatabaseHas('moderation_actions', ['actor_id' => $moderator->id, 'target_id' => $regular->id, 'action' => 'suspend']);
});

test('administrators can create verified accounts from the accounts section', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $session = ['auth.password_confirmed_at' => now()->timestamp];

    $this->actingAs($administrator)->withSession($session)
        ->get(route('admin.users.create'))
        ->assertOk()
        ->assertSee('Crear cuenta')
        ->assertSee('Datos de la cuenta');

    $this->actingAs($administrator)->withSession($session)
        ->post(route('admin.users.store'), [
            'name' => 'Nueva cuenta',
            'username' => 'nueva_cuenta',
            'email' => 'NUEVA@EXAMPLE.COM',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => User::ROLE_USER,
        ])->assertRedirect();

    $this->assertDatabaseHas('users', [
        'username' => 'nueva_cuenta',
        'email' => 'nueva@example.com',
        'role' => User::ROLE_USER,
    ]);
    expect(User::where('username', 'nueva_cuenta')->sole()->hasVerifiedEmail())->toBeTrue();
});

test('administrators can permanently delete accounts and their content', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $moderator = User::factory()->create(['role' => User::ROLE_MODERATOR]);
    $target = User::factory()->create();
    $post = Post::factory()->for($target, 'author')->create();
    $session = ['auth.password_confirmed_at' => now()->timestamp];

    $this->actingAs($administrator)->withSession($session)
        ->delete(route('admin.users.destroy', $target), ['reason' => 'Solicitud de eliminación definitiva.'])
        ->assertRedirectToRoute('admin.users');

    $this->assertDatabaseMissing('users', ['id' => $target->id]);
    $this->assertDatabaseMissing('posts', ['id' => $post->id]);
});

test('administrators can permanently delete posts from moderation', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $post = Post::factory()->create();
    $session = ['auth.password_confirmed_at' => now()->timestamp];

    $this->actingAs($administrator)->withSession($session)
        ->delete(route('admin.posts.destroy', $post), ['reason' => 'Contenido retirado definitivamente.'])
        ->assertRedirectToRoute('admin.posts');

    $this->assertDatabaseMissing('posts', ['id' => $post->id]);
});

test('administrators can create and manage categories from dedicated pages', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $session = ['auth.password_confirmed_at' => now()->timestamp];

    $this->actingAs($administrator)->withSession($session)
        ->get(route('admin.catalog.index', 'categories'))
        ->assertOk()
        ->assertSee('href="'.route('admin.catalog.create', 'categories').'"', false);

    $this->actingAs($administrator)->withSession($session)
        ->get(route('admin.catalog.create', 'categories'))
        ->assertOk()
        ->assertSee('Nueva categoría');

    $this->actingAs($administrator)->withSession($session)
        ->post(route('admin.catalog.store', 'categories'), [
            'name' => 'Nueva categoría',
            'is_active' => '1',
            'reason' => 'Alta inicial del catálogo.',
        ])->assertRedirect();

    $category = Category::query()->where('name', 'Nueva categoría')->sole();
    $this->actingAs($administrator)->withSession($session)
        ->get(route('admin.catalog.manage', ['categories', $category->id]))
        ->assertOk()
        ->assertSee('Editar categoría');
});

test('administrators can update multiple categories at once', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $first = Category::factory()->create();
    $second = Category::factory()->create();
    $session = ['auth.password_confirmed_at' => now()->timestamp];

    $this->actingAs($administrator)->withSession($session)
        ->patch(route('admin.catalog.bulk', 'categories'), [
            'selected' => [$first->id, $second->id],
            'action' => 'disable',
            'reason' => 'Limpieza del catálogo.',
        ])->assertRedirect();

    expect($first->fresh()->is_active)->toBeFalse()
        ->and($first->fresh()->disabled_at)->not->toBeNull()
        ->and($second->fresh()->is_active)->toBeFalse();
});

test('the category catalog filters by status', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $available = Category::factory()->create(['name' => 'Categoría disponible', 'is_active' => true]);
    $disabled = Category::factory()->create(['name' => 'Categoría deshabilitada', 'is_active' => false]);
    $session = ['auth.password_confirmed_at' => now()->timestamp];

    $this->actingAs($administrator)->withSession($session)
        ->get(route('admin.catalog.index', ['catalog' => 'categories', 'state' => 'disabled']))
        ->assertOk()
        ->assertSee($disabled->name)
        ->assertDontSee($available->name);
});

test('the tag catalog has the same management and status controls', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $tag = Tag::factory()->create(['name' => 'Etiquetable']);
    $session = ['auth.password_confirmed_at' => now()->timestamp];

    $this->actingAs($administrator)->withSession($session)
        ->get(route('admin.catalog.index', 'tags'))
        ->assertOk()
        ->assertSee('Crear etiqueta')
        ->assertSee('Estado')
        ->assertSee('Gestionar');

    $this->actingAs($administrator)->withSession($session)
        ->get(route('admin.catalog.manage', ['tags', $tag->id]))
        ->assertOk()
        ->assertSee('Editar etiqueta');
});

test('role badge reconciliation preserves manual awards and skips ineligible accounts', function () {
    $badge = Badge::factory()->create(['is_active' => true, 'rule_type' => 'role', 'rule_values' => [User::ROLE_USER]]);
    $manual = User::factory()->create();
    $automatic = User::factory()->create();
    $suspended = User::factory()->create(['suspended_until' => now()->addDay()]);
    $unverified = User::factory()->unverified()->create();
    $badge->users()->attach($manual, ['source' => 'manual', 'awarded_at' => now()]);

    $sync = app(SyncRoleBadges::class);
    $sync->forBadge($badge);
    $sync->forBadge($badge);

    $this->assertDatabaseHas('badge_user', ['badge_id' => $badge->id, 'user_id' => $automatic->id, 'source' => 'role']);
    foreach ([$suspended, $unverified] as $user) {
        $this->assertDatabaseMissing('badge_user', ['badge_id' => $badge->id, 'user_id' => $user->id]);
    }
    $badge->update(['rule_values' => [User::ROLE_MODERATOR]]);
    $sync->forBadge($badge);
    $this->assertDatabaseMissing('badge_user', ['badge_id' => $badge->id, 'user_id' => $automatic->id]);
    $this->assertDatabaseHas('badge_user', ['badge_id' => $badge->id, 'user_id' => $manual->id, 'source' => 'manual']);
});

test('metric badge progressions create independent levels and keep only the highest reached level', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $target = User::factory()->create();
    $session = ['auth.password_confirmed_at' => now()->timestamp];

    $this->actingAs($administrator)->withSession($session)
        ->post(route('admin.badges.store'), [
            'name' => 'Publicador',
            'description' => 'Progresión de publicaciones.',
            'color' => '#0757b5',
            'icon_svg' => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/></svg>',
            'rule_type' => 'metric',
            'metric' => 'posts',
            'levels' => [
                ['name' => 'Publicador inicial', 'threshold' => 1, 'color' => '#0757b5', 'legend' => 'Primer nivel.'],
                ['name' => 'Publicador avanzado', 'threshold' => 3, 'color' => '#d97706', 'legend' => 'Tercer publicación.'],
            ],
        ])->assertRedirectToRoute('admin.badges');

    $levels = Badge::query()->where('level_group', '!=', null)->orderBy('level')->get();
    expect($levels)->toHaveCount(2);
    expect($levels[0]->name)->toBe('Publicador inicial')
        ->and($levels[1]->name)->toBe('Publicador avanzado')
        ->and($levels[1]->legend)->toBe('Tercer publicación.')
        ->and($levels[1]->color)->toBe('#d97706');

    Post::factory()->count(2)->for($target, 'author')->create();

    app(SyncMetricBadges::class)->forUser($target);
    $this->assertDatabaseHas('badge_user', ['badge_id' => $levels[0]->id, 'user_id' => $target->id, 'source' => 'metric']);

    Post::factory()->for($target, 'author')->create();
    app(SyncMetricBadges::class)->forUser($target);
    $this->assertDatabaseMissing('badge_user', ['badge_id' => $levels[0]->id, 'user_id' => $target->id, 'source' => 'metric']);
    $this->assertDatabaseHas('badge_user', ['badge_id' => $levels[1]->id, 'user_id' => $target->id, 'source' => 'metric']);

    $this->actingAs($administrator)->withSession($session)
        ->get(route('admin.badges.manage', $levels[0]))
        ->assertOk()
        ->assertSeeText('Vista previa de la familia (2)');

    $this->actingAs($administrator)->withSession($session)
        ->patch(route('admin.badges.update', $levels[0]), [
            'name' => $levels[0]->name,
            'rule_type' => 'metric',
            'metric' => 'posts',
            'is_active' => '1',
            'levels' => [
                ['id' => $levels[0]->id, 'name' => 'Publicador inicial', 'threshold' => 1, 'color' => '#0757b5', 'legend' => 'Primer nivel.'],
                ['name' => 'Publicador experto', 'threshold' => 5, 'color' => '#dc2626', 'legend' => 'Quinta publicación.'],
            ],
        ])->assertRedirectToRoute('admin.badges');
    $this->assertDatabaseMissing('badges', ['id' => $levels[1]->id]);
    $this->assertDatabaseHas('badges', ['name' => 'Publicador experto', 'threshold' => 5]);
});

test('multiple accepted solutions in one post count as one metric solution', function () {
    $user = User::factory()->create();
    $firstPost = Post::factory()->for($user, 'author')->create();
    $badge = Badge::factory()->create([
        'rule_type' => 'metric',
        'level_group' => 'solutions-group',
        'level' => 1,
        'metric' => 'solutions',
        'threshold' => 2,
        'is_active' => true,
    ]);

    Comment::factory()->count(3)->for($user, 'author')->for($firstPost, 'post')->create(['is_answer' => true]);
    app(SyncMetricBadges::class)->forUser($user);
    $this->assertDatabaseMissing('badge_user', ['badge_id' => $badge->id, 'user_id' => $user->id]);

    $secondPost = Post::factory()->for($user, 'author')->create();
    Comment::factory()->for($user, 'author')->for($secondPost, 'post')->create(['is_answer' => true]);
    app(SyncMetricBadges::class)->forUser($user);
    $this->assertDatabaseHas('badge_user', ['badge_id' => $badge->id, 'user_id' => $user->id, 'source' => 'metric']);
});

test('administrators can create and assign badges to an account', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $moderator = User::factory()->create(['role' => User::ROLE_MODERATOR]);
    $target = User::factory()->create();
    $session = ['auth.password_confirmed_at' => now()->timestamp];

    $this->actingAs($administrator)->withSession($session)
        ->post(route('admin.badges.store'), [
            'name' => 'Primera cuenta',
            'description' => 'Una insignia especial.',
            'color' => '#d97706',
            'icon_svg' => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/></svg>',
            'rule_type' => 'manual',
        ])->assertRedirectToRoute('admin.badges');

    $badge = Badge::query()->where('name', 'Primera cuenta')->sole();
    $secondBadge = Badge::factory()->create(['name' => 'Participante inicial']);

    $this->actingAs($administrator)->withSession($session)
        ->post(route('admin.badges.store'), [
            'name' => 'Equipo administrador',
            'description' => 'Insignia automática por rol.',
            'color' => '#469F64',
            'icon_svg' => '<svg viewBox="0 0 24 24"><path d="M12 3 4 7v5c0 5 4 8 8 9 4-1 8-4 8-9V7z"/></svg>',
            'rule_type' => 'role',
            'rule_values' => [User::ROLE_ADMINISTRATOR, User::ROLE_MODERATOR],
        ])->assertRedirectToRoute('admin.badges');

    $roleBadge = Badge::query()->where('name', 'Equipo administrador')->sole();
    $this->assertDatabaseHas('badge_user', ['badge_id' => $roleBadge->id, 'user_id' => $administrator->id, 'source' => 'role']);
    $this->assertDatabaseHas('badge_user', ['badge_id' => $roleBadge->id, 'user_id' => $moderator->id, 'source' => 'role']);

    $this->actingAs($administrator)->withSession($session)
        ->get(route('admin.badges'))
        ->assertOk()
        ->assertSee('Gestionar');

    $this->actingAs($administrator)->withSession($session)
        ->get(route('admin.badges.manage', $badge))
        ->assertOk()
        ->assertSee('Editar insignia');

    $this->actingAs($administrator)->withSession($session)
        ->patch(route('admin.badges.reorder'), ['badge_ids' => [$secondBadge->id, $badge->id, $roleBadge->id]])
        ->assertRedirect();

    expect($secondBadge->fresh()->sort_order)->toBe(0)
        ->and($badge->fresh()->sort_order)->toBe(1)
        ->and($roleBadge->fresh()->sort_order)->toBe(2);

    $this->actingAs($administrator)->withSession($session)
        ->post(route('admin.users.badges.store', $target), ['badge_ids' => [$badge->id, $secondBadge->id]])
        ->assertRedirect();

    $this->assertDatabaseHas('badge_user', ['badge_id' => $badge->id, 'user_id' => $target->id]);
    $this->assertDatabaseHas('badge_user', ['badge_id' => $secondBadge->id, 'user_id' => $target->id]);
    $this->get(route('users.show', $target->username))
        ->assertOk()
        ->assertSee('Ver insignia Primera cuenta')
        ->assertSee('Insignia única');

    $this->actingAs($administrator)->get(route('users.show', $target->username))
        ->assertOk()
        ->assertSee(route('admin.users.edit', $target), false);

    $this->actingAs($administrator)->withSession($session)
        ->delete(route('admin.badges.destroy', $badge), ['reason' => 'Insignia obsoleta.'])
        ->assertRedirectToRoute('admin.badges');

    $this->assertDatabaseMissing('badges', ['id' => $badge->id]);
    $this->assertDatabaseMissing('badge_user', ['badge_id' => $badge->id]);
});

test('administrators can create animated WebP badges', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $session = ['auth.password_confirmed_at' => now()->timestamp];

    $this->actingAs($administrator)->withSession($session)
        ->post(route('admin.badges.store'), [
            'name' => 'Pixel animado',
            'description' => 'Insignia animada.',
            'color' => '#d97706',
            'icon_file' => UploadedFile::fake()->create('pixel.webp', 32, 'image/webp'),
            'rule_type' => 'manual',
        ])->assertRedirectToRoute('admin.badges');

    $badge = Badge::query()->where('name', 'Pixel animado')->sole();
    expect($badge->icon_path)->not->toBeNull()
        ->and($badge->icon_svg)->toBe('');

    $this->get(route('badges.icon', $badge))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/webp');
});

test('administrators can replace a badge icon file', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $badge = Badge::factory()->create(['rule_type' => 'manual']);
    $session = ['auth.password_confirmed_at' => now()->timestamp];

    $this->actingAs($administrator)->withSession($session)
        ->patch(route('admin.badges.update', $badge), [
            'name' => $badge->name,
            'description' => $badge->description,
            'color' => $badge->color,
            'icon_file' => UploadedFile::fake()->createWithContent(
                'replacement.svg',
                '<svg viewBox="0 0 24 24"><path d="M2 2h20v20H2z"/></svg>',
            ),
            'rule_type' => $badge->rule_type,
        ])->assertRedirectToRoute('admin.badges');

    expect($badge->refresh()->icon_svg)->toContain('<path d="M2 2h20v20H2z"/>');
});

test('administrators can update role colors', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $session = ['auth.password_confirmed_at' => now()->timestamp];

    $this->actingAs($administrator)->withSession($session)
        ->patch(route('admin.roles.color.update', User::ROLE_MODERATOR), ['color' => '#469F64'])
        ->assertRedirect();

    $this->assertDatabaseHas('role_colors', ['role' => User::ROLE_MODERATOR, 'color' => '#469F64']);
});

test('staff can review appeals and accepting one restores the account', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $target = User::factory()->create(['disabled_at' => now()]);
    $appeal = Appeal::create([
        'user_id' => $target->id,
        'reason' => 'Solicito revisar el bloqueo.',
    ]);
    $session = ['auth.password_confirmed_at' => now()->timestamp];

    $this->actingAs($administrator)->withSession($session)
        ->get(route('admin.appeals'))
        ->assertOk()
        ->assertSeeText('Apelaciones')
        ->assertSeeText('Gestionar')
        ->assertSeeText('Solicito revisar el bloqueo.');

    $this->actingAs($administrator)->withSession($session)
        ->get(route('admin.appeals.show', $appeal))
        ->assertSeeText('Aceptar apelación')
        ->assertSeeText('Rechazar apelación');

    $this->actingAs($administrator)->withSession($session)
        ->patch(route('admin.appeals.review', $appeal), [
            'decision' => Appeal::STATUS_ACCEPTED,
            'resolution' => 'Se habilita la cuenta tras revisar el caso.',
        ])
        ->assertRedirectToRoute('admin.appeals.show', $appeal);

    expect($target->refresh()->disabled_at)->toBeNull()
        ->and($appeal->refresh()->status)->toBe(Appeal::STATUS_ACCEPTED)
        ->and($appeal->resolution)->toBe('Se habilita la cuenta tras revisar el caso.');
});

test('custom roles can be deleted from their configuration page', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $role = Role::create([
        'name' => 'temporary-role',
        'label' => 'Rol temporal',
        'color' => '#469F64',
        'guard_name' => 'web',
    ]);
    $assignedUser = User::factory()->create(['role' => $role->name]);
    $assignedUser->syncRoles([$role->name]);

    $this->actingAs($administrator)->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->get(route('admin.roles.edit', $role))
        ->assertSeeText('Eliminar rol definitivamente')
        ->assertSeeText('Esta acción elimina el rol y desvincula sus cuentas asignadas. No se puede deshacer.')
        ->assertSee('id="delete-role-reason"', false);

    $this->delete(route('admin.roles.destroy', $role), ['reason' => 'Rol temporal ya no es necesario'])
        ->assertRedirectToRoute('admin.roles');

    $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    expect($assignedUser->refresh()->role)->toBe(User::ROLE_USER)
        ->and($assignedUser->hasRole(User::ROLE_USER))->toBeTrue()
        ->and($assignedUser->hasRole($role->name))->toBeFalse();
});

test('administrators can create roles with permissions and publication colors', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $session = ['auth.password_confirmed_at' => now()->timestamp];

    $this->actingAs($administrator)->withSession($session)
        ->post(route('admin.roles.store'), [
            'name' => 'trusted-helper',
            'label' => 'Ayudante confiable',
            'description' => 'Puede moderar contenido de la comunidad.',
            'color' => '#469F64',
            'post_color_enabled' => '1',
            'post_color' => '#DCEFE1',
            'permissions' => ['moderate-content'],
        ])
        ->assertRedirectToRoute('admin.roles');

    $role = Role::query()->where('name', 'trusted-helper')->firstOrFail();
    $this->actingAs($administrator)->withSession($session)
        ->get(route('admin.roles.edit', $role))
        ->assertOk()
        ->assertSeeText('Configuración del rol');

    expect($role->displayLabel())->toBe('Ayudante confiable')
        ->and($role->postColor())->toBe('#DCEFE1')
        ->and($role->hasPermissionTo('moderate-content'))->toBeTrue();
});

test('a new role enables its publication color when a color is submitted directly', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);

    $this->actingAs($administrator)->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->post(route('admin.roles.store'), [
            'name' => 'colored-helper',
            'label' => 'Ayudante con color',
            'color' => '#469F64',
            'post_color' => '#DCEFE1',
        ])->assertRedirectToRoute('admin.roles');

    $role = Role::query()->where('name', 'colored-helper')->firstOrFail();
    expect($role->postColor())->toBe('#DCEFE1');
});

test('new roles default to regular user permissions without publication color', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);

    $response = $this->actingAs($administrator)->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->get(route('admin.roles.create'))
        ->assertOk()
        ->assertSee('name="post_color_enabled"', false)
        ->assertDontSee('name="post_color_enabled" value="1" checked', false);

    foreach (array_keys(User::PARTICIPATION_PERMISSIONS) as $permission) {
        $response->assertSee('name="permissions[]" value="'.$permission.'" checked', false);
    }
});

test('role preview applies publication color to the list view', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);

    $this->actingAs($administrator)->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->get(route('admin.roles.create'))
        ->assertOk()
        ->assertSee('style="--role-color: #0757b5; --post-role-color: transparent; --post-author-color: var(--muted)"', false);

    $role = Role::create([
        'name' => 'preview-role',
        'label' => 'Rol de vista previa',
        'color' => '#469F64',
        'post_color_enabled' => true,
        'post_color' => '#DCEFE1',
        'guard_name' => 'web',
    ]);
    $this->actingAs($administrator)->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->get(route('admin.roles.edit', $role))
        ->assertSee('style="--role-color: #469F64; --post-role-color: #DCEFE1; --post-author-color: #DCEFE1"', false);
});

test('administrators can reorder roles by hierarchy', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $roleIds = Role::query()->orderByDesc('id')->pluck('id')->values()->all();

    $this->actingAs($administrator)->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->patch(route('admin.roles.reorder'), ['role_ids' => $roleIds])
        ->assertRedirect()
        ->assertSessionHas('status', 'La jerarquía de roles fue guardada.');

    foreach ($roleIds as $index => $roleId) {
        $this->assertDatabaseHas('roles', ['id' => $roleId, 'sort_order' => $index]);
    }
});

test('the last active administrator cannot be disabled or demoted', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $unverified = User::factory()->unverified()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $url = route('admin.users.update', $admin);
    $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => now()->timestamp]);

    $this->patch($url, ['action' => 'disable', 'reason' => 'Prueba'])->assertSessionHasErrors('account');
    $this->patch($url, ['action' => 'role', 'reason' => 'Prueba', 'role' => User::ROLE_USER])->assertSessionHasErrors('account');

    expect($admin->fresh()->isAdministrator())->toBeTrue()->and($admin->fresh()->isActive())->toBeTrue();
    expect($unverified->isActive())->toBeFalse();
    $this->assertDatabaseCount('moderation_actions', 0);
});

test('history renders actions for custom roles', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    DB::table('moderation_actions')->insert([
        'actor_id' => $administrator->id,
        'target_type' => 'user',
        'target_id' => $administrator->id,
        'action' => 'role:test',
        'reason' => 'Asignación de rol personalizado.',
        'created_at' => now(),
    ]);

    $this->actingAs($administrator)->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->get(route('admin.history'))
        ->assertOk()
        ->assertSeeText('Asignar Test');
});

test('administrators can disable and restore accounts without removing their public content', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $post = Post::factory()->create();
    $user = $post->author;
    $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => now()->timestamp]);

    $this->patch(route('admin.users.update', $user), ['action' => 'disable', 'reason' => 'Acceso deshabilitado.'])->assertRedirect();
    $this->get(route('posts.show', $post))->assertOk()->assertSee($post->title);
    expect($user->fresh()->isActive())->toBeFalse();
    $this->patch(route('admin.users.update', $user), ['action' => 'enable', 'reason' => 'Cuenta restaurada.'])->assertRedirect();

    expect($user->fresh()->isActive())->toBeTrue();
});

test('catalog removal requires reassignment and moderators can correct classification', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $moderator = User::factory()->create(['role' => User::ROLE_MODERATOR]);
    $post = Post::factory()->create();
    $category = Category::factory()->create();
    $tag = Tag::factory()->create();
    $original = $post->category_id;
    $catalog = route('admin.catalog.destroy', ['categories', $original]);
    $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => now()->timestamp]);

    $this->delete($catalog, ['reason' => 'Limpieza del catálogo.'])->assertSessionHasErrors('name');
    $this->actingAs($moderator)->patch(route('admin.posts.classification', $post), [
        'category_id' => $category->id, 'tag_names' => [$tag->name], 'reason' => 'Clasificación corregida.',
    ])->assertRedirect();
    $this->actingAs($admin)->delete($catalog, ['reason' => 'Se reasignaron las publicaciones.'])->assertRedirect();

    $this->assertDatabaseHas('posts', ['id' => $post->id, 'category_id' => $category->id]);
    $this->assertDatabaseMissing('categories', ['id' => $original]);
    $this->assertDatabaseHas('post_tag', ['post_id' => $post->id, 'tag_id' => $tag->id]);
});

test('moderators can close and reopen a published question without losing its marked answers', function () {
    $post = Post::factory()->create();
    $comment = Comment::factory()->for($post)->create(['is_answer' => true]);
    $moderator = User::factory()->create(['role' => User::ROLE_MODERATOR]);
    $url = route('admin.target.change', ['post', $post->id]);
    $this->actingAs($moderator)->withSession(['auth.password_confirmed_at' => now()->timestamp]);

    $this->patch($url, ['action' => 'close', 'reason' => 'Se cerró el hilo.'])->assertRedirect();
    $this->get(route('posts.show', $post))->assertOk()->assertSee('Cerrada')->assertSee('Solución');
    $this->patch($url, ['action' => 'reopen', 'reason' => 'Se reabrió el hilo.'])->assertRedirect();

    $this->assertDatabaseHas('posts', ['id' => $post->id, 'closed_at' => null]);
    $this->assertDatabaseHas('comments', ['id' => $comment->id, 'is_answer' => true]);
});

test('administrators can revoke and restore an individual participation permission without changing the role', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $regular = User::factory()->create();
    $url = route('admin.users.update', $regular);
    $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => now()->timestamp]);

    $this->patch($url, ['action' => 'permissions', 'permissions' => ['publish'], 'reason' => 'Restricción temporal.'])->assertRedirect();
    $this->actingAs($regular->fresh())->get(route('posts.create'))->assertForbidden();
    expect($regular->fresh()->role)->toBe(User::ROLE_USER);
    $this->actingAs($admin)->patch($url, ['action' => 'permissions', 'reason' => 'Se restableció el permiso.'])->assertRedirect();

    $this->actingAs($regular->fresh())->get(route('posts.create'))->assertOk();
    $this->assertDatabaseHas('moderation_actions', ['actor_id' => $admin->id, 'target_id' => $regular->id, 'action' => 'permissions']);
});
