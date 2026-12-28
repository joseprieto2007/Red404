<?php

namespace App\Actions;

use App\Models\Badge;
use App\Models\User;
use App\Support\BadgeConditionCatalog;
use Illuminate\Support\Facades\DB;

class EvaluateBadgeConditions
{
    /**
     * Evaluate only the conditions affected by the event that just occurred.
     *
     * @param  list<string>|null  $conditionKeys
     */
    public function forUser(User $user, ?array $conditionKeys = null): void
    {
        $keys = $conditionKeys ?? BadgeConditionCatalog::numericKeys();
        if ($keys === []) {
            return;
        }

        $badges = Badge::query()->whereIn('rule_type', $keys)->get();
        $values = [];

        foreach ($badges->groupBy('rule_type') as $conditionKey => $conditionBadges) {
            $values[$conditionKey] = BadgeConditionCatalog::value($user, $conditionKey);
            foreach ($conditionBadges as $badge) {
                $this->evaluate($user, $badge, $values[$conditionKey]);
            }
        }
    }

    public function forBadge(Badge $badge): void
    {
        if (! in_array($badge->rule_type, BadgeConditionCatalog::numericKeys(), true)) {
            return;
        }

        User::query()->select(['id', 'email_verified_at', 'disabled_at', 'suspended_until', 'created_at'])->chunkById(100, function ($users) use ($badge): void {
            foreach ($users as $user) {
                $this->forUser($user, [$badge->rule_type]);
            }
        });
    }

    public function all(): void
    {
        User::query()->select(['id', 'email_verified_at', 'disabled_at', 'suspended_until', 'created_at'])->chunkById(100, function ($users): void {
            foreach ($users as $user) {
                $this->forUser($user);
            }
        });
    }

    public function renderLegend(Badge $badge, User $user, ?int $progress = null): string
    {
        $progress ??= BadgeConditionCatalog::value($user, $badge->rule_type);
        $required = (int) $badge->rule_value;
        $definition = BadgeConditionCatalog::get($badge->rule_type);

        return strtr($badge->description, [
            '{cantidad}' => (string) $required,
            '{progreso}' => (string) $progress,
            '{faltantes}' => (string) max(0, $required - $progress),
            '{usuario}' => $user->name,
            '{otorgadas}' => (string) $badge->users()->count(),
            '{unidad}' => (string) ($definition['unit'] ?? ''),
        ]);
    }

    private function evaluate(User $user, Badge $badge, int $progress): void
    {
        $assignment = DB::table('badge_user')
            ->where('badge_id', $badge->id)
            ->where('user_id', $user->id)
            ->where('source', 'condition');
        $hasAssignment = (clone $assignment)->exists();

        if (! $badge->is_active || ! $user->isActive()) {
            if (! $badge->is_permanent) {
                $assignment->delete();
            }

            return;
        }

        $eligible = $progress >= (int) $badge->rule_value;
        if (! $eligible) {
            if (! $badge->is_permanent) {
                $assignment->delete();
            }

            return;
        }

        if (! $hasAssignment && ! DB::table('badge_user')
            ->where('badge_id', $badge->id)
            ->where('user_id', $user->id)
            ->exists()) {
            DB::table('badge_user')->insertOrIgnore([
                'badge_id' => $badge->id,
                'user_id' => $user->id,
                'awarded_by' => null,
                'awarded_at' => now(),
                'source' => 'condition',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
