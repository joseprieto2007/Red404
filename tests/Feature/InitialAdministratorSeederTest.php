<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\InitialAdministratorSeeder;

test('the initial administrator seeder defaults the username to joseprieto', function () {
    $email = 'alejandroprietosal@gmail.com';

    config([
        'app.initial_administrator.email' => $email,
        'app.initial_administrator.password' => 'temporary-test-password',
        'app.initial_administrator.name' => 'José Prieto',
    ]);

    Role::query()->firstOrCreate(
        ['name' => User::ROLE_ADMINISTRATOR, 'guard_name' => 'web'],
        ['label' => 'Administrator'],
    );
    $administrator = User::factory()->create([
        'email' => $email,
        'username' => 'admin',
        'role' => User::ROLE_ADMINISTRATOR,
    ]);

    app(InitialAdministratorSeeder::class)->run();

    expect($administrator->fresh()->username)->toBe('joseprieto');
    $this->assertDatabaseCount('users', 1);
});
