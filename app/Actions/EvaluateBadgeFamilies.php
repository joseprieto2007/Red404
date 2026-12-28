<?php

namespace App\Actions;

use App\Models\Badge;
use App\Models\BadgeFamily;
use App\Models\User;
use App\Support\BadgeConditionCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EvaluateBadgeFamilies
{
    /**
     * Reconcile all families affected by the supplied metrics.
     *
     * @param  list<string>  $conditionKeys
     * @param  array<string, int>  $progressByCondition
     */
    public function forUser(User $user, array $conditionKeys, array $progressByCondition = []): void
    {
        $families = BadgeFamily::query()
            ->with(['badges' => fn ($badges) => $badges->orderBy('rule_value')->orderBy('id')])
            ->whereIn('rule_type', $conditionKeys)
            ->get();

        foreach ($families as $family) {
            $progress = $progressByCondition[$family->rule_type]
                ?? BadgeConditionCatalog::value($user, $family->rule_type);
            $this->sync($user, $family, $progress);
        }
    }

    public function forFamily(BadgeFamily $family): void
    {
        if (! $family->badges()->exists()) {
            return;
        }

        User::query()
            ->select(['id', 'email_verified_at', 'disabled_at', 'suspended_until', 'created_at'])
            ->chunkById(100, function ($users) use ($family): void {
                foreach ($users as $user) {
                    $this->forUser($user, [$family->rule_type]);
                }
            });
    }

    public function all(): void
    {
        User::query()
            ->select(['id', 'email_verified_at', 'disabled_at', 'suspended_until', 'created_at'])
            ->chunkById(100, function ($users): void {
                foreach ($users as $user) {
                    $this->forUser($user, BadgeConditionCatalog::numericKeys());
                }
            });
    }

    private function sync(User $user, BadgeFamily $family, int $progress): void
    {
        DB::transaction(function () use ($user, $family, $progress): void {
            $lockedFamily = BadgeFamily::query()->lockForUpdate()->findOrFail($family->id);
            $levels = $family->badges
                ->filter(fn (Badge $badge): bool => $badge->is_active && $badge->rule_value !== null)
                ->sortBy(fn (Badge $badge): array => [(int) $badge->rule_value, $badge->id])
                ->values();

            $currentBadgeId = DB::table('badge_user')
                ->where('family_id', $lockedFamily->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->value('badge_id');

            if (! $lockedFamily->is_active || ! $user->isActive()) {
                if ($currentBadgeId !== null) {
                    $this->replaceAssignment($user, $lockedFamily, (int) $currentBadgeId, null, notify: false);
                }

                return;
            }

            $eligible = $levels->filter(fn (Badge $badge): bool => (int) $badge->rule_value <= $progress);
            $target = $eligible->last();

            if ($lockedFamily->is_permanent) {
                $historicalBadgeId = DB::table('badge_award_histories')
                    ->where('badge_award_histories.family_id', $lockedFamily->id)
                    ->where('badge_award_histories.user_id', $user->id)
                    ->where('badge_award_histories.action', 'awarded')
                    ->join('badges', 'badges.id', '=', 'badge_award_histories.badge_id')
                    ->orderByDesc('badges.rule_value')
                    ->value('badge_award_histories.badge_id');
                $historicalTarget = $levels->firstWhere('id', (int) $historicalBadgeId);
                if ($historicalTarget !== null && ($target === null || (int) $historicalTarget->rule_value > (int) $target->rule_value)) {
                    $target = $historicalTarget;
                }
            }

            if ($currentBadgeId !== null && $target?->id === (int) $currentBadgeId) {
                return;
            }

            $notify = $target !== null
                && ($currentBadgeId === null || (int) $target->rule_value > $this->badgeRequirement((int) $currentBadgeId));
            $this->replaceAssignment($user, $lockedFamily, $currentBadgeId === null ? null : (int) $currentBadgeId, $target, $notify);
        });
    }

    private function replaceAssignment(User $user, BadgeFamily $family, ?int $currentBadgeId, ?Badge $target, bool $notify): void
    {
        if ($currentBadgeId !== null) {
            DB::table('badge_user')
                ->where('family_id', $family->id)
                ->where('user_id', $user->id)
                ->delete();
            DB::table('badge_award_histories')
                ->where('family_id', $family->id)
                ->where('user_id', $user->id)
                ->whereNull('ended_at')
                ->update(['ended_at' => now()]);
            DB::table('badge_award_histories')->insert([
                'family_id' => $family->id,
                'badge_id' => $currentBadgeId,
                'user_id' => $user->id,
                'action' => $target === null ? 'revoked' : 'demoted',
                'source' => 'family',
                'occurred_at' => now(),
                'ended_at' => now(),
                'metadata' => json_encode(['family' => $family->slug], JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if ($target === null) {
            return;
        }

        DB::table('badge_user')->insertOrIgnore([
            'badge_id' => $target->id,
            'family_id' => $family->id,
            'user_id' => $user->id,
            'awarded_by' => null,
            'awarded_at' => now(),
            'source' => 'family',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('badge_award_histories')->insert([
            'family_id' => $family->id,
            'badge_id' => $target->id,
            'user_id' => $user->id,
            'action' => 'awarded',
            'source' => 'family',
            'occurred_at' => now(),
            'metadata' => json_encode(['family' => $family->slug], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($notify && $family->notifications_enabled) {
            $this->notifyLevel($user, $family, $target);
        }
    }

    private function badgeRequirement(int $badgeId): int
    {
        return (int) Badge::query()->whereKey($badgeId)->value('rule_value');
    }

    private function notifyLevel(User $user, BadgeFamily $family, Badge $badge): void
    {
        $user->notifications()->create([
            'id' => Str::uuid()->toString(),
            'type' => 'badge-level',
            'data' => [
                'family_id' => $family->id,
                'family_name' => $family->name,
                'badge_id' => $badge->id,
                'badge_name' => $badge->name,
                'level' => $family->badges->where('is_active', true)->where('rule_value', '<=', $badge->rule_value)->count(),
            ],
        ]);
    }
}
