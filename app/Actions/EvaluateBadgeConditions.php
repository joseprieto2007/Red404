<?php

namespace App\Actions;

use App\Models\Badge;
use App\Models\BadgeFamily;
use App\Models\User;
use App\Support\BadgeConditionCatalog;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class EvaluateBadgeConditions
{
    public function __construct(private EvaluateBadgeFamilies $families, private NotifyBadgeAward $notify) {}

    /**
     * Evaluate only the conditions affected by the event that just occurred.
     *
     * @param  list<string>|null  $conditionKeys
     */
    public function forUser(User $user, ?array $conditionKeys = null): void
    {
        $keys = $this->expandKeys($conditionKeys ?? BadgeConditionCatalog::numericKeys());
        if ($keys === []) {
            return;
        }

        [$badges, $families] = $this->catalog($keys);
        $this->evaluateUser($user, $keys, $badges, $families);
    }

    public function forBadge(Badge $badge): void
    {
        if ($badge->family_id !== null) {
            $this->families->forFamily($badge->family);

            return;
        }

        if (! in_array($badge->rule_type, BadgeConditionCatalog::numericKeys(), true)) {
            return;
        }

        User::query()->select(['id', 'email_verified_at', 'disabled_at', 'suspended_until', 'created_at'])->chunkById(100, function ($users) use ($badge): void {
            $this->forUsers($users, [$badge->rule_type]);
        });
    }

    public function all(): void
    {
        User::query()->select(['id', 'email_verified_at', 'disabled_at', 'suspended_until', 'created_at'])->chunkById(100, function ($users): void {
            $this->forUsers($users);
        });
    }

    public function renderLegend(Badge $badge, User $user, ?int $progress = null): string
    {
        return $badge->description;
    }

    /**
     * Reuse the condition catalog across a batch of users instead of reloading it per user.
     *
     * @param  iterable<User>  $users
     * @param  list<string>|null  $conditionKeys
     */
    private function forUsers(iterable $users, ?array $conditionKeys = null): void
    {
        $keys = $this->expandKeys($conditionKeys ?? BadgeConditionCatalog::numericKeys());
        if ($keys === []) {
            return;
        }

        [$badges, $families] = $this->catalog($keys);
        foreach ($users as $user) {
            $this->evaluateUser($user, $keys, $badges, $families);
        }
    }

    /**
     * @param  list<string>  $keys
     * @return list<string>
     */
    private function expandKeys(array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        $familyKeys = BadgeFamily::query()
            ->whereIn('rule_type', array_values(array_intersect($keys, BadgeConditionCatalog::familyKeys())))
            ->pluck('rule_type')->unique()->values()->all();

        return array_values(array_unique([...$keys, ...$familyKeys]));
    }

    /**
     * @param  list<string>  $keys
     * @return array{0: Collection<int, Badge>, 1: Collection<int, BadgeFamily>}
     */
    private function catalog(array $keys): array
    {
        return [
            Badge::query()->whereNull('family_id')->whereIn('rule_type', $keys)->get(),
            BadgeFamily::query()
                ->with(['badges' => fn ($badges) => $badges->orderBy('rule_value')->orderBy('id')])
                ->whereIn('rule_type', array_values(array_intersect($keys, BadgeConditionCatalog::familyKeys())))->get(),
        ];
    }

    /**
     * @param  list<string>  $keys
     * @param  Collection<int, Badge>  $badges
     * @param  Collection<int, BadgeFamily>  $families
     */
    private function evaluateUser(User $user, array $keys, Collection $badges, Collection $families): void
    {
        $values = BadgeConditionCatalog::values($user, $keys);
        $badgeIds = $badges->modelKeys();
        $assignments = $badgeIds === []
            ? []
            : DB::table('badge_user')->where('user_id', $user->id)->whereIn('badge_id', $badgeIds)
                ->get(['badge_id', 'source'])->mapWithKeys(fn (object $row): array => [(int) $row->badge_id => $row->source])->all();
        $activeHistories = $badgeIds === []
            ? []
            : DB::table('badge_award_histories')->where('user_id', $user->id)->whereIn('badge_id', $badgeIds)
                ->whereNull('ended_at')->pluck('badge_id')->map(fn (mixed $id): int => (int) $id)->flip()->all();

        foreach ($badges->groupBy('rule_type') as $conditionKey => $conditionBadges) {
            $definition = BadgeConditionCatalog::get($conditionKey);
            foreach ($conditionBadges as $badge) {
                $this->evaluate($user, $badge, $values[$conditionKey] ?? 0, $definition, $assignments, $activeHistories);
            }
        }

        $this->families->syncForUser($user, $families, $values);
    }

    /**
     * @param  array<string, mixed>  $definition
     * @param  array<int, string>  $assignments
     * @param  array<int, int>  $activeHistories
     */
    private function evaluate(User $user, Badge $badge, int $progress, array $definition, array &$assignments, array &$activeHistories): void
    {
        $hasConditionAssignment = ($assignments[$badge->id] ?? null) === 'condition';
        $isEligibleUser = $definition['requires_verified_email'] ? $user->isActive() : $user->isEnabled();
        $meetsRequirement = BadgeConditionCatalog::meetsRequirement(
            $badge->rule_type,
            $progress,
            $badge->rule_value !== null ? (int) $badge->rule_value : null,
        );

        if (! $badge->is_active || ! $isEligibleUser || ! $meetsRequirement) {
            if (! $badge->is_permanent) {
                if ($hasConditionAssignment) {
                    DB::table('badge_user')
                        ->where('badge_id', $badge->id)
                        ->where('user_id', $user->id)
                        ->where('source', 'condition')
                        ->delete();
                    unset($assignments[$badge->id]);
                }
                $this->recordHistory($user, $badge, 'revoked', $activeHistories);
            }

            return;
        }

        if (array_key_exists($badge->id, $assignments)) {
            return;
        }

        DB::table('badge_user')->insertOrIgnore([
            'badge_id' => $badge->id,
            'user_id' => $user->id,
            'awarded_by' => null,
            'awarded_at' => now(),
            'source' => 'condition',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $assignments[$badge->id] = 'condition';
        $this->recordHistory($user, $badge, 'awarded', $activeHistories);
        $this->notify->forUser($user, $badge);
    }

    /** @param  array<int, int>  $activeHistories */
    private function recordHistory(User $user, Badge $badge, string $action, array &$activeHistories): void
    {
        $active = isset($activeHistories[$badge->id]);
        if ($action !== 'awarded' && ! $active) {
            return;
        }

        if ($active) {
            DB::table('badge_award_histories')
                ->where('badge_id', $badge->id)
                ->where('user_id', $user->id)
                ->whereNull('ended_at')
                ->update(['ended_at' => now()]);
            if ($action !== 'awarded') {
                unset($activeHistories[$badge->id]);
            }
        }
        DB::table('badge_award_histories')->insert([
            'badge_id' => $badge->id,
            'user_id' => $user->id,
            'action' => $action,
            'source' => 'condition',
            'occurred_at' => now(),
            'ended_at' => $action === 'awarded' ? null : now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        if ($action === 'awarded') {
            $activeHistories[$badge->id] = $badge->id;
        }
    }
}
