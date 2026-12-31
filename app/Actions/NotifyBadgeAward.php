<?php

namespace App\Actions;

use App\Models\Badge;
use App\Models\User;
use Illuminate\Support\Str;

class NotifyBadgeAward
{
    /**
     * Queue the hidden badge celebration shown on the owner's profile.
     *
     * @param  array<string, mixed>  $extra
     */
    public function forUser(User $user, Badge $badge, array $extra = []): void
    {
        $pending = $user->notifications()
            ->where('type', 'badge-level')
            ->whereNull('read_at')
            ->get(['data']);

        if ($pending->contains(fn (object $notification): bool => ($notification->data['badge_id'] ?? null) === $badge->id)) {
            return;
        }

        $user->notifications()->create([
            'id' => Str::uuid()->toString(),
            'type' => 'badge-level',
            'data' => ['badge_id' => $badge->id, 'badge_name' => $badge->name, ...$extra],
        ]);
    }
}
