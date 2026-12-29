<?php

namespace App\Actions;

use App\Models\Badge;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AwardFoundingBadge
{
    public function __construct(private NotifyBadgeAward $notify) {}

    public function forUser(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $badge = Badge::query()->where('name', 'Usuario Precursor')->first();

            if ($badge === null) {
                return;
            }

            $accountNumber = User::query()
                ->where('id', '<=', $user->id)
                ->where('username', '!=', User::SYSTEM_USERNAME)
                ->lockForUpdate()
                ->count();

            if ($accountNumber > 25) {
                return;
            }

            $awarded = DB::table('badge_user')->insertOrIgnore([
                'badge_id' => $badge->id,
                'user_id' => $user->id,
                'awarded_by' => null,
                'awarded_at' => now(),
                'source' => 'milestone',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($awarded > 0) {
                $this->notify->forUser($user, $badge);
            }
        });
    }
}
