<?php

use App\Models\MediaUpload;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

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

Artisan::command('forum:prune-media', function (): void {
    MediaUpload::whereNull('post_id')->whereNull('answer_id')->where('updated_at', '<', now()->subDay())
        ->chunkById(200, function ($uploads): void {
            foreach ($uploads as $upload) {
                DB::transaction(function () use ($upload): void {
                    $temporary = MediaUpload::whereNull('post_id')->whereNull('answer_id')
                        ->where('updated_at', '<', now()->subDay())->lockForUpdate()->find($upload->id);
                    if ($temporary && Storage::disk('local')->delete($temporary->path)) {
                        $temporary->delete();
                    }
                }, 3);
            }
        });
})->purpose('Delete expired temporary editor images');

Schedule::command('forum:prune-media')->hourly()->withoutOverlapping();
