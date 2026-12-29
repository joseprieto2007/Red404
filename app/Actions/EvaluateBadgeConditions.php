<?php

namespace App\Actions;

use App\Models\Badge;
use App\Models\BadgeFamily;
use App\Models\User;
use App\Support\BadgeConditionCatalog;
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
        $keys = $conditionKeys ?? BadgeConditionCatalog::numericKeys();
        if ($keys === []) {
            return;
        }

        $familyKeys = BadgeFamily::query()->whereIn('rule_type', $keys)->pluck('rule_type')->unique()->values()->all();
        $keys = array_values(array_unique([...$keys, ...$familyKeys]));
        $badges = Badge::query()->whereNull('family_id')->whereIn('rule_type', $keys)->get();
        $values = array_combine(
            $keys,
            array_map(fn (string $key): int => BadgeConditionCatalog::value($user, $key), $keys),
        );

        foreach ($badges->groupBy('rule_type') as $conditionKey => $conditionBadges) {
            foreach ($conditionBadges as $badge) {
                $this->evaluate($user, $badge, $values[$conditionKey]);
            }
        }

        $this->families->forUser($user, $keys, $values);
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

        $familyValues = $this->familyLegendValues($badge, $user, $progress);

        return strtr($badge->description, [
            '{cantidad}' => (string) $required,
            '{progreso}' => (string) $progress,
            '{faltantes}' => (string) max(0, $required - $progress),
            '{usuario}' => $user->name,
            '{otorgadas}' => (string) $badge->users()->count(),
            '{unidad}' => (string) ($definition['unit'] ?? ''),
            '{familia}' => $familyValues['family'],
            '{nivel}' => $familyValues['level'],
            '{total_niveles}' => $familyValues['total_levels'],
            '{siguiente_nivel}' => $familyValues['next_level'],
            '{siguiente_insignia}' => $familyValues['next_badge'],
            '{siguiente_requisito}' => $familyValues['next_requirement'],
            '{faltantes_siguiente}' => $familyValues['remaining_next'],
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
                $this->recordHistory($user, $badge, 'revoked');
            }

            return;
        }

        $eligible = $progress >= (int) $badge->rule_value;
        if (! $eligible) {
            if (! $badge->is_permanent) {
                $assignment->delete();
                $this->recordHistory($user, $badge, 'revoked');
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
            $this->recordHistory($user, $badge, 'awarded');
            $this->notify->forUser($user, $badge);
        }
    }

    /** @return array<string, string> */
    private function familyLegendValues(Badge $badge, User $user, int $progress): array
    {
        if ($badge->family_id === null) {
            return array_fill_keys([
                'family', 'level', 'total_levels', 'next_level', 'next_badge', 'next_requirement', 'remaining_next',
            ], '');
        }

        $family = $badge->family()->firstOrFail();
        $levels = $family->badges
            ->filter(fn (Badge $level): bool => $level->is_active)
            ->sortBy('rule_value')
            ->values();
        $position = $levels->search(fn (Badge $level): bool => $level->id === $badge->id);
        $next = $levels->first(fn (Badge $level): bool => (int) $level->rule_value > $progress);
        $nextLevel = $next instanceof Badge
            ? (string) ((int) $levels->search(fn (Badge $level): bool => $level->id === $next->id) + 1)
            : '';

        return [
            'family' => $family->name,
            'level' => $position === false ? '' : (string) ((int) $position + 1),
            'total_levels' => (string) $levels->count(),
            'next_level' => $nextLevel,
            'next_badge' => $next instanceof Badge ? $next->name : '',
            'next_requirement' => $next instanceof Badge ? (string) $next->rule_value : '',
            'remaining_next' => $next instanceof Badge ? (string) max(0, (int) $next->rule_value - $progress) : '0',
        ];
    }

    private function recordHistory(User $user, Badge $badge, string $action): void
    {
        $active = DB::table('badge_award_histories')
            ->where('badge_id', $badge->id)
            ->where('user_id', $user->id)
            ->whereNull('ended_at')
            ->exists();
        if ($action !== 'awarded' && ! $active) {
            return;
        }

        if ($active) {
            DB::table('badge_award_histories')
                ->where('badge_id', $badge->id)
                ->where('user_id', $user->id)
                ->whereNull('ended_at')
                ->update(['ended_at' => now()]);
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
    }
}
