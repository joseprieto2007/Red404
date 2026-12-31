<?php

use App\Models\Badge;
use App\Models\User;

test('the verify email command verifies a user by username', function () {
    $badge = Badge::factory()->create([
        'name' => 'Equipo Oficial',
        'rule_type' => 'role',
        'rule_values' => ['administrator', 'moderator'],
        'is_permanent' => true,
    ]);
    $user = User::factory()->unverified()->create([
        'username' => 'joseprieto',
        'role' => User::ROLE_ADMINISTRATOR,
    ]);
    $user->syncRoles([User::ROLE_ADMINISTRATOR]);

    $this->artisan('user:verify-email', ['username' => 'joseprieto'])
        ->expectsOutput('El correo de joseprieto fue verificado.')
        ->assertSuccessful();

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $this->assertDatabaseHas('badge_user', ['badge_id' => $badge->id, 'user_id' => $user->id, 'source' => 'role']);
});

test('the verify email command reports an already verified account', function () {
    $user = User::factory()->create(['username' => 'verificado']);

    $this->artisan('user:verify-email', ['username' => 'verificado'])
        ->expectsOutput('El correo de verificado ya estaba verificado.')
        ->assertSuccessful();

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('the verify email command reports an unknown username', function () {
    $this->artisan('user:verify-email', ['username' => 'inexistente'])
        ->expectsOutput('No se encontró ningún usuario con ese nombre.')
        ->assertFailed();
});
