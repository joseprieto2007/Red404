<?php

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\ProductionAccountCleanupSeeder;
use Illuminate\Support\Facades\Hash;

test('it keeps the configured administrator and Red404 while preserving other accounts’ content anonymously', function () {
    config([
        'app.env' => 'production',
        'app.initial_administrator.email' => 'alejandroprietosal@gmail.com',
        'app.initial_administrator.password' => 'temporary-password-for-test',
        'app.initial_administrator.name' => 'Alejandro Prieto',
        'app.initial_administrator.username' => 'joseprieto',
    ]);

    $administrator = User::factory()->create([
        'email' => 'alejandroprietosal@gmail.com',
        'username' => 'admin',
        'role' => User::ROLE_ADMINISTRATOR,
    ]);
    $system = User::factory()->create([
        'email' => 'sistema@red404.test',
        'username' => User::SYSTEM_USERNAME,
    ]);
    $accountToRemove = User::factory()->create();
    $post = Post::factory()->for($accountToRemove, 'author')->create();
    $comment = Comment::factory()->for($post)->for($accountToRemove, 'author')->create();

    app(ProductionAccountCleanupSeeder::class)->run();

    $administrator->refresh();
    $post->refresh();
    $comment->refresh();

    expect($administrator->username)->toBe('joseprieto')
        ->and(Hash::check('temporary-password-for-test', $administrator->password))->toBeTrue()
        ->and($post->author_id)->toBeNull()
        ->and($comment->author_id)->toBeNull();

    $this->assertModelExists($administrator);
    $this->assertModelExists($system);
    $this->assertModelMissing($accountToRemove);
    $this->assertModelExists($post);
    $this->assertModelExists($comment);
    $this->assertDatabaseCount('users', 2);
});

test('it refuses to run outside production without changing accounts', function () {
    $user = User::factory()->create();

    expect(fn () => app(ProductionAccountCleanupSeeder::class)->run())
        ->toThrow(RuntimeException::class, 'Este seeder solo se puede ejecutar en producción.');

    $this->assertModelExists($user);
});
