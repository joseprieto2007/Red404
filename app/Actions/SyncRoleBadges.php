<?php

namespace App\Actions;

use App\Models\Badge;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class SyncRoleBadges
{
    public function __construct(private NotifyBadgeAward $notify) {}

    public function forUser(User $user): void
    {
        if (! $user->isActive()) {
            $user->badges()->wherePivot('source', 'role')->detach();

            return;
        }

        $roleBadges = Badge::query()
            ->where('is_active', true)
            ->where('rule_type', 'role')
            ->where(function ($query) use ($user): void {
                $query->whereJsonContains('rule_values', $user->role)
                    ->orWhere(function ($legacy) use ($user): void {
                        $legacy->whereNull('rule_values')->where('rule_value', $user->role);
                    });
            })
            ->pluck('id');

        $user->badges()->wherePivot('source', 'role')
            ->whereNotIn('badges.id', $roleBadges)
            ->detach();

        if ($roleBadges->isNotEmpty()) {
            $missing = $roleBadges->diff($user->badges()->pluck('badges.id'));
            if ($missing->isNotEmpty()) {
                $user->badges()->attach($missing->values()->all(), ['awarded_at' => now(), 'source' => 'role']);
                Badge::query()->whereKey($missing)->get()
                    ->each(function (Badge $badge) use ($user): void {
                        $this->notify->forUser($user, $badge);
                    });
            }
        }
    }

    public function forBadge(Badge $badge): void
    {
        $assignments = DB::table('badge_user')->where('badge_id', $badge->id)->where('source', 'role');
        if (! $badge->is_active || $badge->rule_type !== 'role') {
            $assignments->delete();

            return;
        }

        $now = now();
        $eligible = User::query()->select('id')
            ->whereIn('role', $badge->rule_values ?? [$badge->rule_value])
            ->whereNotNull('email_verified_at')->whereNull('disabled_at')
            ->where(fn (Builder $query) => $query->whereNull('suspended_until')->orWhere('suspended_until', '<=', $now));
        $assignments->whereNotIn('user_id', $eligible)->delete();

        $eligible->whereDoesntHave('badges', fn (Builder $query) => $query->whereKey($badge->id))
            ->chunkById(100, function ($users) use ($badge, $now): void {
                $badge->users()->attach($users->modelKeys(), ['source' => 'role', 'awarded_at' => $now]);
            });
    }
}
