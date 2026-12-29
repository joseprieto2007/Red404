<?php

use App\Actions\AwardFoundingBadge;
use App\Actions\EvaluateBadgeConditions;
use App\Actions\SyncRoleBadges;
use App\Models\Badge;
use App\Models\BadgeFamily;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function familyBadge(BadgeFamily $family, string $name, int $requirement, bool $active = true): Badge
{
    return Badge::factory()->create([
        'name' => $name,
        'rule_type' => $family->rule_type,
        'rule_value' => $requirement,
        'family_id' => $family->id,
        'is_active' => $active,
        'is_permanent' => $family->is_permanent,
    ]);
}

test('an administrator can create a family from a catalog condition', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);

    $response = $this->actingAs($administrator)
        ->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->post(route('admin.badge-families.store'), [
            'name' => 'Familia de publicaciones',
            'description' => 'Progresión de publicaciones.',
            'rule_type' => 'posts_count',
            'is_active' => 1,
            'notifications_enabled' => 1,
        ]);

    $family = BadgeFamily::query()->where('name', 'Familia de publicaciones')->sole();
    $response->assertRedirectToRoute('admin.badge-families.show', $family);
    $this->assertDatabaseHas('badge_families', [
        'id' => $family->id,
        'rule_type' => 'posts_count',
        'is_active' => true,
    ]);
});

test('the founding badge is assigned only to the first twenty-five accounts', function () {
    User::factory()->count(24)->create();
    $twentyFifth = User::factory()->create();
    $twentySixth = User::factory()->create();
    $badge = Badge::factory()->create(['name' => 'Usuario Precursor', 'is_permanent' => true]);

    $award = app(AwardFoundingBadge::class);
    $award->forUser($twentyFifth);
    $award->forUser($twentySixth);

    $this->assertDatabaseHas('badge_user', ['badge_id' => $badge->id, 'user_id' => $twentyFifth->id, 'source' => 'milestone']);
    $this->assertDatabaseMissing('badge_user', ['badge_id' => $badge->id, 'user_id' => $twentySixth->id]);
    expect($twentyFifth->notifications()->where('type', 'badge-level')->whereNull('read_at')->count())->toBe(1)
        ->and($twentySixth->notifications()->where('type', 'badge-level')->count())->toBe(0);
});

test('gaining a role badge queues a profile celebration', function () {
    $user = User::factory()->create();
    $badge = Badge::factory()->create([
        'name' => 'Equipo Oficial',
        'rule_type' => 'role',
        'rule_values' => ['administrator'],
        'is_permanent' => true,
    ]);

    $sync = app(SyncRoleBadges::class);
    $sync->forUser($user);
    expect($user->badges()->whereKey($badge->id)->exists())->toBeFalse();

    $user->forceFill(['role' => User::ROLE_ADMINISTRATOR])->save();
    $sync->forUser($user);

    $this->assertDatabaseHas('badge_user', ['badge_id' => $badge->id, 'user_id' => $user->id, 'source' => 'role']);
    expect($user->notifications()->where('type', 'badge-level')->whereNull('read_at')->count())->toBe(1);
});

test('a stale badge celebration is dismissed so newer badges still appear', function () {
    $user = User::factory()->create();
    $badge = Badge::factory()->create(['name' => 'Insignia vigente']);
    $user->badges()->attach($badge->id, ['awarded_at' => now(), 'source' => 'manual']);
    $staleNotification = $user->notifications()->create([
        'id' => Str::uuid()->toString(),
        'type' => 'badge-level',
        'data' => ['badge_id' => 999999, 'badge_name' => 'Insignia eliminada'],
    ]);
    $currentNotification = $user->notifications()->create([
        'id' => Str::uuid()->toString(),
        'type' => 'badge-level',
        'data' => ['badge_id' => $badge->id, 'badge_name' => $badge->name],
    ]);
    $currentNotification->forceFill(['created_at' => now()->subMinute()])->save();

    $this->actingAs($user)->get(route('users.show', $user))
        ->assertOk()
        ->assertSee('data-badge-celebration', escape: false)
        ->assertSeeText($badge->name);

    expect($staleNotification->fresh()->read_at)->not->toBeNull()
        ->and($currentNotification->fresh()->read_at)->not->toBeNull();
});

test('a new family badge inherits the family condition through the existing badge form', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $family = BadgeFamily::factory()->create(['rule_type' => 'posts_count']);

    $this->actingAs($administrator)
        ->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->post(route('admin.badges.store'), [
            'name' => 'Primer publicador',
            'description' => 'Nivel {nivel} de {familia}.',
            'color' => '#0757b5',
            'icon_svg' => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/></svg>',
            'rule_type' => 'manual',
            'rule_value' => 10,
            'family_id' => $family->id,
        ])->assertRedirectToRoute('admin.badge-families.show', $family);

    $this->assertDatabaseHas('badges', [
        'name' => 'Primer publicador',
        'family_id' => $family->id,
        'rule_type' => 'posts_count',
        'rule_value' => 10,
    ]);
});

test('the family evaluator awards only the highest eligible level and records progression history', function () {
    $user = User::factory()->create();
    $family = BadgeFamily::factory()->create(['rule_type' => 'posts_count']);
    $first = familyBadge($family, 'Publicador I', 10);
    $second = familyBadge($family, 'Publicador II', 25);
    $third = familyBadge($family, 'Publicador III', 50);
    Post::factory()->count(25)->for($user, 'author')->create();

    app(EvaluateBadgeConditions::class)->forUser($user, ['posts_count']);

    $this->assertDatabaseHas('badge_user', ['user_id' => $user->id, 'badge_id' => $second->id, 'family_id' => $family->id, 'source' => 'family']);
    $this->assertDatabaseMissing('badge_user', ['user_id' => $user->id, 'badge_id' => $first->id]);
    $this->assertDatabaseMissing('badge_user', ['user_id' => $user->id, 'badge_id' => $third->id]);
    expect(DB::table('badge_user')->where('user_id', $user->id)->where('family_id', $family->id)->count())->toBe(1);
    expect(DB::table('badge_award_histories')->where('user_id', $user->id)->where('action', 'awarded')->count())->toBe(1);
});

test('a user can ascend, descend, and later reach a newly inserted intermediate level', function () {
    $user = User::factory()->create();
    $family = BadgeFamily::factory()->create(['rule_type' => 'posts_count']);
    $first = familyBadge($family, 'Publicador I', 10);
    $third = familyBadge($family, 'Publicador III', 50);
    $posts = Post::factory()->count(25)->for($user, 'author')->create();
    $evaluator = app(EvaluateBadgeConditions::class);

    $evaluator->forUser($user, ['posts_count']);
    $this->assertDatabaseHas('badge_user', ['badge_id' => $first->id, 'user_id' => $user->id]);

    Post::factory()->count(30)->for($user, 'author')->create();
    $evaluator->forUser($user, ['posts_count']);
    $this->assertDatabaseHas('badge_user', ['badge_id' => $third->id, 'user_id' => $user->id]);
    $this->assertDatabaseMissing('badge_user', ['badge_id' => $first->id, 'user_id' => $user->id]);

    $posts->take(46)->each(fn (Post $post): bool => (bool) $post->forceFill(['hidden_at' => now()])->save());
    $evaluator->forUser($user, ['posts_count']);
    $this->assertDatabaseHas('badge_user', ['badge_id' => $first->id, 'user_id' => $user->id]);
    $this->assertDatabaseMissing('badge_user', ['badge_id' => $third->id, 'user_id' => $user->id]);

    $middle = familyBadge($family, 'Publicador II', 25);
    $evaluator->forUser($user, ['posts_count']);
    $this->assertDatabaseHas('badge_user', ['badge_id' => $middle->id, 'user_id' => $user->id]);
    $this->assertDatabaseHas('badge_award_histories', ['badge_id' => $third->id, 'action' => 'demoted', 'user_id' => $user->id]);
});

test('permanent families preserve the highest reached level after progress decreases', function () {
    $user = User::factory()->create();
    $family = BadgeFamily::factory()->create(['rule_type' => 'posts_count', 'is_permanent' => true]);
    $level = familyBadge($family, 'Permanente II', 25);
    $posts = Post::factory()->count(25)->for($user, 'author')->create();
    $evaluator = app(EvaluateBadgeConditions::class);

    $evaluator->forUser($user, ['posts_count']);
    $posts->each(fn (Post $post): bool => (bool) $post->forceFill(['hidden_at' => now()])->save());
    $evaluator->forUser($user, ['posts_count']);

    $this->assertDatabaseHas('badge_user', ['badge_id' => $level->id, 'user_id' => $user->id]);
    expect(DB::table('badge_award_histories')->where('badge_id', $level->id)->where('action', 'demoted')->exists())->toBeFalse();
});

test('family notifications are emitted once per newly reached level', function () {
    $user = User::factory()->create();
    $family = BadgeFamily::factory()->create(['rule_type' => 'posts_count', 'notifications_enabled' => true]);
    familyBadge($family, 'Notificación I', 1);
    Post::factory()->for($user, 'author')->create();
    $evaluator = app(EvaluateBadgeConditions::class);

    $evaluator->forUser($user, ['posts_count']);
    $evaluator->forUser($user, ['posts_count']);

    expect(DB::table('notifications')->where('notifiable_id', $user->id)->where('type', 'badge-level')->count())->toBe(1);
});

test('an unread badge level opens a profile celebration and leaves the inbox list', function () {
    $user = User::factory()->create();
    $family = BadgeFamily::factory()->create(['rule_type' => 'posts_count', 'notifications_enabled' => true]);
    $badge = familyBadge($family, 'Faro de prueba', 1);
    Post::factory()->for($user, 'author')->create();

    app(EvaluateBadgeConditions::class)->forUser($user, ['posts_count']);
    $notification = $user->notifications()->where('type', 'badge-level')->sole();

    $this->actingAs($user)
        ->get(route('users.show', $user))
        ->assertOk()
        ->assertSee('data-badge-celebration', escape: false)
        ->assertSeeText($badge->name);

    expect(DB::table('notifications')->where('id', $notification->id)->value('read_at'))->not->toBeNull();

    $this->actingAs($user)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertDontSeeText($badge->name);
});

test('duplicate requirements and incompatible family links are rejected', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $family = BadgeFamily::factory()->create(['rule_type' => 'posts_count']);
    familyBadge($family, 'Existente', 10);
    $candidate = Badge::factory()->create(['rule_type' => 'posts_count', 'rule_value' => 10]);

    $this->actingAs($administrator)
        ->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->post(route('admin.badge-families.levels.link', $family), ['badge_id' => $candidate->id])
        ->assertUnprocessable();

    $otherFamily = BadgeFamily::factory()->create(['rule_type' => 'posts_count']);
    $incompatible = Badge::factory()->create(['rule_type' => 'comments_count', 'rule_value' => 20]);
    $this->actingAs($administrator)
        ->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->post(route('admin.badge-families.levels.link', $otherFamily), ['badge_id' => $incompatible->id])
        ->assertUnprocessable();
    $this->assertDatabaseHas('badges', ['id' => $incompatible->id, 'family_id' => null]);
});

test('family legend variables describe the next level and maximum state', function () {
    $user = User::factory()->create();
    $family = BadgeFamily::factory()->create(['rule_type' => 'posts_count']);
    $badge = familyBadge($family, 'Leyenda I', 10);
    $badge->update(['description' => '{familia} nivel {nivel} de {total_niveles}; siguiente {siguiente_nivel}: {siguiente_requisito}.']);
    familyBadge($family, 'Leyenda II', 25);
    Post::factory()->count(10)->for($user, 'author')->create();

    $legend = app(EvaluateBadgeConditions::class)->renderLegend(
        $badge->fresh(),
        $user,
    );

    expect($legend)->toContain($family->name, '2', '25');
});

test('family evaluation calculates a shared metric once for all levels', function () {
    $user = User::factory()->create();
    $family = BadgeFamily::factory()->create(['rule_type' => 'posts_count']);
    familyBadge($family, 'Rendimiento I', 1);
    familyBadge($family, 'Rendimiento II', 2);
    Post::factory()->count(2)->for($user, 'author')->create();
    $queries = [];
    DB::listen(function ($query) use (&$queries): void {
        $queries[] = strtolower($query->sql);
    });

    app(EvaluateBadgeConditions::class)->forUser($user, ['posts_count']);

    expect(collect($queries)->filter(fn (string $sql): bool => str_contains($sql, 'count(') && str_contains($sql, 'posts'))->count())->toBe(1);
});

test('deactivating a family removes its active level without touching independent badges', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $user = User::factory()->create();
    $family = BadgeFamily::factory()->create(['rule_type' => 'posts_count']);
    $familyBadge = familyBadge($family, 'Desactivable', 1);
    $independent = Badge::factory()->create(['rule_type' => 'posts_count', 'rule_value' => 1]);
    Post::factory()->for($user, 'author')->create();
    $evaluator = app(EvaluateBadgeConditions::class);
    $evaluator->forUser($user, ['posts_count']);

    $this->actingAs($administrator)
        ->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->patch(route('admin.badge-families.update', $family), [
            'name' => $family->name,
            'description' => $family->description,
            'rule_type' => $family->rule_type,
            'is_active' => 0,
            'notifications_enabled' => 1,
        ])->assertRedirectToRoute('admin.badge-families.show', $family);

    $this->assertDatabaseMissing('badge_user', ['badge_id' => $familyBadge->id, 'user_id' => $user->id]);
    $this->assertDatabaseHas('badge_user', ['badge_id' => $independent->id, 'user_id' => $user->id, 'source' => 'condition']);
    $this->assertDatabaseHas('badge_award_histories', ['badge_id' => $familyBadge->id, 'action' => 'revoked', 'source' => 'family']);
});
