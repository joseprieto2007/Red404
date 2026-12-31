<?php

use App\Actions\ModerationLog;
use App\Actions\SyncRoleBadges;
use App\Models\Category;
use App\Models\MediaUpload;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('forum:promote-admin {username}', function (): int {
    $username = $this->argument('username');
    $user = is_string($username) ? DB::transaction(function () use ($username): ?User {
        $candidate = User::where('username', strtolower($username))->lockForUpdate()->first();
        if (! $candidate?->isActive()) {
            return null;
        }
        $candidate->forceFill(['role' => User::ROLE_ADMINISTRATOR])->save();
        app(ModerationLog::class)->record(null, 'user', $candidate->id, 'role:administrator', 'Asignación desde la consola.');
        app(SyncRoleBadges::class)->forUser($candidate);

        return $candidate;
    }, 3) : null;

    if (! $user) {
        $this->error('An active, verified account is required.');

        return 1;
    }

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
Schedule::command('forum:evaluate-badge-conditions')->daily()->withoutOverlapping();

Artisan::command('forum:prune-categories', function (): void {
    $cutoff = now()->subDays(Category::INACTIVE_RETENTION_DAYS);
    $deleted = 0;

    Category::query()
        ->where('is_active', false)
        ->where('updated_at', '<=', $cutoff)
        ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('posts')
            ->whereColumn('posts.category_id', 'categories.id'))
        ->chunkById(100, function ($categories) use ($cutoff, &$deleted): void {
            foreach ($categories as $category) {
                DB::transaction(function () use ($category, $cutoff, &$deleted): void {
                    $locked = Category::whereKey($category->id)->lockForUpdate()->first();
                    if (! $locked || $locked->is_active || $locked->updated_at === null || $locked->updated_at->greaterThan($cutoff)
                        || Post::withTrashed()->where('category_id', $locked->id)->exists()) {
                        return;
                    }

                    $locked->delete();
                    app(ModerationLog::class)->record(
                        null,
                        'categories',
                        $locked->id,
                        'remove',
                        'Eliminación automática tras '.Category::INACTIVE_RETENTION_DAYS.' días inactiva.',
                    );
                    $deleted++;
                }, 3);
            }
        });

    $this->info("Se eliminaron {$deleted} categorías inactivas.");
})->purpose('Delete inactive categories without posts after their retention period');

Schedule::command('forum:prune-categories')->hourly()->withoutOverlapping();
