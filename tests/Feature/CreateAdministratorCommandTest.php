<?php

use App\Models\Badge;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('the create admin command creates a verified administrator', function () {
    $badge = Badge::factory()->create([
        'name' => 'Equipo Oficial',
        'rule_type' => 'role',
        'rule_values' => ['administrator', 'moderator'],
        'is_permanent' => true,
    ]);

    $this->artisan('user:create-admin', [
        'username' => 'AdminUser',
        '--name' => 'Admin User',
        '--email' => 'Admin@Example.com',
        '--password' => 'super-secret-password',
    ])
        ->expectsOutput('El administrador adminuser fue creado.')
        ->assertSuccessful();

    $user = User::where('username', 'adminuser')->sole();

    expect($user->email)->toBe('admin@example.com')
        ->and($user->name)->toBe('Admin User')
        ->and($user->role)->toBe(User::ROLE_ADMINISTRATOR)
        ->and($user->hasRole(User::ROLE_ADMINISTRATOR))->toBeTrue()
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and(Hash::check('super-secret-password', $user->password))->toBeTrue();
    $this->assertDatabaseHas('badge_user', ['badge_id' => $badge->id, 'user_id' => $user->id, 'source' => 'role']);
});

test('the create admin command rejects invalid or duplicate accounts', function () {
    User::factory()->create(['username' => 'adminuser', 'email' => 'admin@example.com']);

    $this->artisan('user:create-admin', [
        'username' => 'adminuser',
        '--name' => 'Admin User',
        '--email' => 'admin@example.com',
        '--password' => 'super-secret-password',
    ])->assertFailed();

    $this->artisan('user:create-admin', [
        'username' => 'nuevo',
        '--name' => 'Nuevo',
        '--email' => 'nuevo@example.com',
        '--password' => 'corta',
    ])->assertFailed();

    expect(User::count())->toBe(1);
});
