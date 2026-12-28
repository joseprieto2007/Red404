<?php

namespace App\Actions;

use App\Models\Badge;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SyncMetricBadges
{
    public function forUser(User $user): void
    {
        $groups = Badge::query()
            ->where('rule_type', 'metric')
            ->whereNotNull('level_group')
            ->get()
            ->groupBy('level_group');

        foreach ($groups as $levels) {
            $metric = $levels->first()->metric;
            $count = match ($metric) {
                'posts' => Post::visible()->where('author_id', $user->id)->count(),
                'comments' => Comment::visible()->where('author_id', $user->id)->count(),
                'solutions' => (int) Comment::visible()
                    ->where('author_id', $user->id)
                    ->where('is_answer', true)
                    ->selectRaw('count(distinct post_id) as aggregate')
                    ->value('aggregate'),
                default => 0,
            };
            $current = $levels
                ->filter(fn (Badge $badge): bool => $badge->is_active && $badge->threshold !== null && $badge->threshold <= $count)
                ->sortByDesc('threshold')
                ->first();
            $levelIds = $levels->modelKeys();
            $metricAssignments = DB::table('badge_user')
                ->where('user_id', $user->id)
                ->whereIn('badge_id', $levelIds)
                ->where('source', 'metric');

            if ($current === null) {
                $metricAssignments->delete();

                continue;
            }

            $metricAssignments->where('badge_id', '!=', $current->id)->delete();
            if (! DB::table('badge_user')->where('user_id', $user->id)->where('badge_id', $current->id)->exists()) {
                DB::table('badge_user')->insert([
                    'badge_id' => $current->id,
                    'user_id' => $user->id,
                    'awarded_by' => null,
                    'awarded_at' => now(),
                    'source' => 'metric',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function all(): void
    {
        User::query()->select('id')->chunkById(100, function ($users): void {
            foreach ($users as $user) {
                $this->forUser($user);
            }
        });
    }
}
