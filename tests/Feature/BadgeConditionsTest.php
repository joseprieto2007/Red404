<?php

use App\Actions\EvaluateBadgeConditions;
use App\Models\Badge;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Support\BadgeConditionCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

test('the badge condition catalog exposes stable definitions without legend variables', function () {
    $definition = BadgeConditionCatalog::get('posts_count');

    expect($definition['data_type'])->toBe('integer')
        ->and($definition['unit'])->toBe('publicaciones')
        ->and($definition)->not->toHaveKey('variables');

    $firstAccounts = BadgeConditionCatalog::get('account_number');

    expect($firstAccounts['label'])->toBe('Primeras cuentas')
        ->and($firstAccounts['comparison'])->toBe('lte')
        ->and($firstAccounts['requires_verified_email'])->toBeFalse();
});

test('the first accounts condition awards only accounts within the configured maximum', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();
    $third = User::factory()->create();
    $badge = Badge::factory()->create([
        'name' => 'Usuario Precursor',
        'rule_type' => 'account_number',
        'rule_value' => 2,
        'is_permanent' => true,
    ]);
    $evaluator = app(EvaluateBadgeConditions::class);

    foreach ([$first, $second, $third] as $user) {
        $evaluator->forUser($user, ['account_number']);
    }
    $evaluator->forUser($second, ['account_number']);

    $this->assertDatabaseHas('badge_user', ['badge_id' => $badge->id, 'user_id' => $first->id, 'source' => 'condition']);
    $this->assertDatabaseHas('badge_user', ['badge_id' => $badge->id, 'user_id' => $second->id, 'source' => 'condition']);
    $this->assertDatabaseMissing('badge_user', ['badge_id' => $badge->id, 'user_id' => $third->id]);
    expect(DB::table('badge_user')->where('badge_id', $badge->id)->where('user_id', $second->id)->count())->toBe(1)
        ->and($second->notifications()->where('type', 'badge-level')->count())->toBe(1)
        ->and($third->notifications()->where('type', 'badge-level')->count())->toBe(0);
});

test('registration applies the first accounts rule before email verification', function () {
    Notification::fake();
    $badge = Badge::factory()->create([
        'name' => 'Usuario Precursor',
        'rule_type' => 'account_number',
        'rule_value' => 20,
        'is_permanent' => true,
    ]);

    $this->post(route('register'), [
        'username' => 'fundador',
        'name' => 'Fundador',
        'email' => 'fundador@example.com',
        'password' => 'my registration password!',
        'password_confirmation' => 'my registration password!',
    ])->assertRedirectToRoute('verification.notice');

    $user = User::where('username', 'fundador')->sole();

    expect($user->hasVerifiedEmail())->toBeFalse();
    $this->assertDatabaseHas('badge_user', ['badge_id' => $badge->id, 'user_id' => $user->id, 'source' => 'condition']);
});

test('a numeric condition assigns at the threshold, avoids duplicates, and preserves its legend', function () {
    $user = User::factory()->create();
    $badge = Badge::factory()->create([
        'rule_type' => 'posts_count',
        'rule_value' => '2',
        'description' => 'Has alcanzado el requisito.',
    ]);
    $evaluator = app(EvaluateBadgeConditions::class);

    Post::factory()->for($user, 'author')->create();
    $evaluator->forUser($user, ['posts_count']);
    $this->assertDatabaseMissing('badge_user', ['badge_id' => $badge->id, 'user_id' => $user->id]);

    Post::factory()->for($user, 'author')->create();
    $evaluator->forUser($user, ['posts_count']);
    $evaluator->forUser($user, ['posts_count']);

    $this->assertDatabaseHas('badge_user', [
        'badge_id' => $badge->id,
        'user_id' => $user->id,
        'source' => 'condition',
    ]);
    expect($badge->fresh()->description)->toBe('Has alcanzado el requisito.');
    expect($evaluator->renderLegend($badge->fresh(), $user))->toBe('Has alcanzado el requisito.');
    expect(DB::table('badge_user')->where('badge_id', $badge->id)->where('user_id', $user->id)->count())->toBe(1);
});

test('conditions detach when progress drops unless the badge is permanent', function () {
    $user = User::factory()->create();
    $post = Post::factory()->for($user, 'author')->create();
    $badge = Badge::factory()->create([
        'rule_type' => 'posts_count',
        'rule_value' => '1',
        'is_permanent' => false,
    ]);
    $evaluator = app(EvaluateBadgeConditions::class);

    $evaluator->forUser($user, ['posts_count']);
    $this->assertDatabaseHas('badge_user', ['badge_id' => $badge->id, 'user_id' => $user->id]);

    $post->forceFill(['hidden_at' => now()])->save();
    $evaluator->forUser($user, ['posts_count']);
    $this->assertDatabaseMissing('badge_user', ['badge_id' => $badge->id, 'user_id' => $user->id]);

    $badge->update(['is_permanent' => true]);
    $post->forceFill(['hidden_at' => null])->save();
    $evaluator->forUser($user, ['posts_count']);
    $post->forceFill(['hidden_at' => now()])->save();
    $evaluator->forUser($user, ['posts_count']);
    $this->assertDatabaseHas('badge_user', ['badge_id' => $badge->id, 'user_id' => $user->id]);
});

test('metrics shared by multiple badges are read once per user evaluation', function () {
    $user = User::factory()->create();
    Post::factory()->count(2)->for($user, 'author')->create();
    Badge::factory()->count(2)->create(['rule_type' => 'posts_count', 'rule_value' => '1']);
    $queries = [];
    DB::listen(function ($query) use (&$queries): void {
        $queries[] = strtolower($query->sql);
    });

    app(EvaluateBadgeConditions::class)->forUser($user, ['posts_count']);

    $postCountQueries = collect($queries)->filter(fn (string $sql): bool => str_contains($sql, 'count(') && str_contains($sql, 'posts'))->count();
    expect($postCountQueries)->toBe(1);
});

test('grouped metric reads return the same values as individual metrics', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $category = Category::factory()->create()->id;
    $post = Post::factory()->for($user, 'author')->create(['category_id' => $category]);
    Post::factory()->contribution()->for($user, 'author')->create(['category_id' => $category]);
    $root = Comment::forceCreate(['post_id' => $post->id, 'author_id' => $user->id, 'body' => 'Raíz']);
    Comment::forceCreate(['post_id' => $post->id, 'author_id' => $user->id, 'body' => 'Respuesta', 'parent_id' => $root->id, 'is_answer' => true]);
    $post->likes()->attach($other->id);
    $user->followers()->attach($other->id);
    $post->bookmarks()->attach($other->id);

    $keys = BadgeConditionCatalog::numericKeys();
    $expected = [];
    foreach ($keys as $key) {
        $expected[$key] = BadgeConditionCatalog::value($user, $key);
    }

    $queries = [];
    DB::listen(function ($query) use (&$queries): void {
        $queries[] = strtolower($query->sql);
    });

    $values = BadgeConditionCatalog::values($user, $keys);

    expect($values)->toEqual($expected)
        ->and(count($queries))->toBeLessThan(count($keys));
});

test('batch condition evaluation reuses the catalog across users', function () {
    $users = User::factory()->count(6)->create();
    $badge = Badge::factory()->create(['rule_type' => 'posts_count', 'rule_value' => '1']);
    foreach ($users as $user) {
        Post::factory()->for($user, 'author')->create();
    }

    $queries = [];
    DB::listen(function ($query) use (&$queries): void {
        $queries[] = strtolower($query->sql);
    });

    app(EvaluateBadgeConditions::class)->forBadge($badge);

    $catalogQueries = collect($queries)->filter(fn (string $sql): bool => str_contains($sql, 'badge_families') || str_contains($sql, 'from "badges"') || str_contains($sql, 'from `badges`'))->count();
    expect($catalogQueries)->toBeLessThanOrEqual(4)
        ->and(DB::table('badge_user')->where('badge_id', $badge->id)->count())->toBe(6);
});

test('the admin form exposes conditions and numeric parameters without technical syntax', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);

    $this->actingAs($administrator)
        ->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->get(route('admin.badges.create'))
        ->assertOk()
        ->assertSeeText('Publicaciones publicadas')
        ->assertSeeText('Soluciones marcadas')
        ->assertSeeText('Primeras cuentas')
        ->assertDontSeeText('Variables disponibles');
});

test('administrators can create a numeric condition and existing users are reevaluated', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $target = User::factory()->create();
    Post::factory()->count(2)->for($target, 'author')->create();
    $session = ['auth.password_confirmed_at' => now()->timestamp];

    $this->actingAs($administrator)->withSession($session)
        ->post(route('admin.badges.store'), [
            'name' => 'Publicador',
            'description' => 'Alcanza el requisito.',
            'color' => '#0757b5',
            'icon_svg' => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/></svg>',
            'rule_type' => 'posts_count',
            'rule_value' => 2,
        ])->assertRedirectToRoute('admin.badges');

    $badge = Badge::query()->where('name', 'Publicador')->sole();
    $this->assertDatabaseHas('badge_user', [
        'badge_id' => $badge->id,
        'user_id' => $target->id,
        'source' => 'condition',
    ]);

    $this->actingAs($administrator)->withSession($session)
        ->post(route('admin.badges.store'), [
            'name' => 'Condición inválida',
            'description' => '{texto_literal}',
            'color' => '#0757b5',
            'icon_svg' => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/></svg>',
            'rule_type' => 'posts_count',
            'rule_value' => 2,
        ])->assertRedirectToRoute('admin.badges');

    expect(Badge::query()->where('name', 'Condición inválida')->value('description'))->toBe('{texto_literal}');
});
