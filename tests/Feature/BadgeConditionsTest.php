<?php

use App\Actions\EvaluateBadgeConditions;
use App\Models\Badge;
use App\Models\Post;
use App\Models\User;
use App\Support\BadgeConditionCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

test('the badge condition catalog exposes stable definitions and safe variables', function () {
    $definition = BadgeConditionCatalog::get('posts_count');

    expect($definition['data_type'])->toBe('integer')
        ->and($definition['unit'])->toBe('publicaciones')
        ->and(BadgeConditionCatalog::variablesFor('posts_count'))->toContain('cantidad', 'progreso', 'faltantes');

    BadgeConditionCatalog::validateLegend('Has alcanzado {progreso} de {cantidad} publicaciones.', 'posts_count');

    expect(fn () => BadgeConditionCatalog::validateLegend('{ejecutar_codigo}', 'posts_count'))
        ->toThrow(ValidationException::class);
});

test('a numeric condition assigns at the threshold, avoids duplicates, and renders its legend', function () {
    $user = User::factory()->create();
    $badge = Badge::factory()->create([
        'rule_type' => 'posts_count',
        'rule_value' => '2',
        'description' => 'Has alcanzado {progreso} de {cantidad} {unidad}. Te faltan {faltantes}.',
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
    expect($badge->fresh()->description)->toBe('Has alcanzado {progreso} de {cantidad} {unidad}. Te faltan {faltantes}.');
    expect($evaluator->renderLegend($badge->fresh(), $user))->toBe('Has alcanzado 2 de 2 publicaciones. Te faltan 0.');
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

test('the admin form exposes conditions and numeric parameters without technical syntax', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);

    $this->actingAs($administrator)
        ->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->get(route('admin.badges.create'))
        ->assertOk()
        ->assertSeeText('Publicaciones publicadas')
        ->assertSeeText('Soluciones marcadas')
        ->assertSeeText('Variables disponibles');
});

test('administrators can create a numeric condition and existing users are reevaluated', function () {
    $administrator = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
    $target = User::factory()->create();
    Post::factory()->count(2)->for($target, 'author')->create();
    $session = ['auth.password_confirmed_at' => now()->timestamp];

    $this->actingAs($administrator)->withSession($session)
        ->post(route('admin.badges.store'), [
            'name' => 'Publicador',
            'description' => 'Alcanza {cantidad} {unidad}.',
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
            'description' => '{codigo_no_permitido}',
            'color' => '#0757b5',
            'icon_svg' => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/></svg>',
            'rule_type' => 'posts_count',
            'rule_value' => 2,
        ])->assertSessionHasErrors('description');
});
