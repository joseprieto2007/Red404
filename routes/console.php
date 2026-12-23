<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

Artisan::command('forum:promote-admin {username}', function (): int {
    $username = $this->argument('username');
    $user = is_string($username) ? User::where('username', strtolower($username))->first() : null;

    if (! $user?->isActive()) {
        $this->error('An active, verified account is required.');

        return 1;
    }

    $user->forceFill(['role' => User::ROLE_ADMINISTRATOR])->save();
    $this->info("{$user->username} is now an administrator.");

    return 0;
})->purpose('Promote a verified active account to administrator');
