<?php

namespace App\Actions;

use App\Models\Badge;
use App\Models\User;

class SyncRoleBadges
{
    public function forUser(User $user): void
    {
        $roleBadges = Badge::query()
            ->where('is_active', true)
            ->where('rule_type', 'role')
            ->where(function ($query) use ($user): void {
                $query->whereJsonContains('rule_values', $user->role)
                    ->orWhere(function ($legacy) use ($user): void {
                        $legacy->whereNull('rule_values')->where('rule_value', $user->role);
                    });
            })
            ->get();

        if (! $user->isActive()) {
            $user->badges()->wherePivot('source', 'role')->detach();

            return;
        }

        $user->badges()->wherePivot('source', 'role')
            ->whereNotIn('badges.id', $roleBadges->modelKeys())
            ->detach();

        foreach ($roleBadges as $badge) {
            if (! $user->badges()->whereKey($badge->id)->exists()) {
                $user->badges()->attach($badge, [
                    'awarded_by' => null,
                    'awarded_at' => now(),
                    'source' => 'role',
                ]);
            }
        }
    }

    public function all(): void
    {
        User::query()->chunkById(100, function ($users): void {
            foreach ($users as $user) {
                $this->forUser($user);
            }
        });
    }
}
