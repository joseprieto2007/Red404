<?php

use App\Models\Badge;
use App\Models\User;

test('the make admin command promotes a user by username', function () {
    $badge = Badge::factory()->create([
        'name' => 'Equipo Oficial',
        'rule_type' => 'role',
        'rule_values' => ['administrator', 'moderator'],
        'is_permanent' => true,
    ]);
    $user = User::factory()->create(['username' => 'joseprieto']);

    $this->artisan('user:make-admin', ['username' => 'joseprieto'])
        ->expectsOutput('joseprieto ahora es administrador.')
        ->assertSuccessful();

    expect($user->fresh()->role)->toBe(User::ROLE_ADMINISTRATOR)
        ->and($user->fresh()->hasRole(User::ROLE_ADMINISTRATOR))->toBeTrue();
    $this->assertDatabaseHas('badge_user', ['badge_id' => $badge->id, 'user_id' => $user->id, 'source' => 'role']);
    expect($user->notifications()->where('type', 'badge-level')->whereNull('read_at')->count())->toBe(1);
});

test('the make admin command reports an unknown username', function () {
    $this->artisan('user:make-admin', ['username' => 'inexistente'])
        ->expectsOutput('No se encontró ningún usuario con ese nombre.')
        ->assertFailed();
});
