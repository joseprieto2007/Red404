<?php

namespace App\Http\Controllers;

use App\Actions\EvaluateBadgeFamilies;
use App\Models\Badge;
use App\Models\BadgeFamily;
use App\Support\BadgeConditionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BadgeFamilyController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $families = BadgeFamily::query()
            ->withCount('badges')
            ->select('badge_families.*')
            ->selectSub(
                DB::table('badge_user')
                    ->join('badges', 'badges.id', '=', 'badge_user.badge_id')
                    ->whereColumn('badges.family_id', 'badge_families.id')
                    ->selectRaw('count(distinct badge_user.user_id)'),
                'users_count',
            )
            ->when($search !== '', fn ($query) => $query->where(fn ($family) => $family
                ->where('name', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%")))
            ->orderBy('name')
            ->get();

        return view('admin.badge-families', ['families' => $families, 'search' => $search]);
    }

    public function create(): View
    {
        return view('admin.badge-family-form', [
            'family' => new BadgeFamily(['is_active' => true, 'notifications_enabled' => true]),
            'conditions' => $this->conditions(),
            'hasLevels' => false,
        ]);
    }

    public function store(Request $request, EvaluateBadgeFamilies $evaluator): RedirectResponse
    {
        $input = $this->validated($request);
        $family = BadgeFamily::create([
            'name' => $input['name'],
            'slug' => Str::slug($input['name']).'-'.Str::lower(Str::random(6)),
            'description' => $input['description'],
            'rule_type' => $input['rule_type'],
            'is_active' => $request->boolean('is_active'),
            'is_permanent' => $request->boolean('is_permanent'),
            'notifications_enabled' => $request->boolean('notifications_enabled'),
        ]);

        $evaluator->forFamily($family);

        return redirect()->route('admin.badge-families.show', $family)->with('status', 'La familia fue creada correctamente.');
    }

    public function show(BadgeFamily $family): View
    {
        $family->load(['badges' => fn ($badges) => $badges->withCount('users')]);
        $compatibleBadges = Badge::query()
            ->whereNull('family_id')
            ->where('rule_type', $family->rule_type)
            ->whereNotNull('rule_value')
            ->orderBy('rule_value')
            ->get();

        return view('admin.badge-family-manage', ['family' => $family, 'compatibleBadges' => $compatibleBadges]);
    }

    public function edit(BadgeFamily $family): View
    {
        return view('admin.badge-family-form', [
            'family' => $family,
            'conditions' => $this->conditions(),
            'hasLevels' => $family->badges()->exists(),
        ]);
    }

    public function update(Request $request, BadgeFamily $family, EvaluateBadgeFamilies $evaluator): RedirectResponse
    {
        $input = $this->validated($request, $family);
        $family->fill([
            'name' => $input['name'],
            'description' => $input['description'],
            'rule_type' => $input['rule_type'],
            'is_active' => $request->boolean('is_active'),
            'is_permanent' => $request->boolean('is_permanent'),
            'notifications_enabled' => $request->boolean('notifications_enabled'),
        ])->save();
        $family->badges()->update([
            'rule_type' => $family->rule_type,
            'is_permanent' => $family->is_permanent,
        ]);
        $evaluator->forFamily($family->fresh());

        return redirect()->route('admin.badge-families.show', $family)->with('status', 'La familia fue actualizada correctamente.');
    }

    public function destroy(Request $request, BadgeFamily $family): RedirectResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:1500'],
            'confirm_impact' => ['accepted'],
        ]);

        DB::transaction(function () use ($family): void {
            $badgeIds = $family->badges()->pluck('id');
            $assignments = DB::table('badge_user')->whereIn('badge_id', $badgeIds)->where('source', 'family')->get();
            foreach ($assignments as $assignment) {
                DB::table('badge_award_histories')->insert([
                    'family_id' => $family->id,
                    'badge_id' => $assignment->badge_id,
                    'user_id' => $assignment->user_id,
                    'action' => 'admin_revoked',
                    'source' => 'admin',
                    'occurred_at' => now(),
                    'ended_at' => now(),
                    'metadata' => json_encode(['reason' => 'family_deleted'], JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            DB::table('badge_user')->whereIn('badge_id', $badgeIds)->where('source', 'family')->delete();
            DB::table('badge_award_histories')
                ->where('family_id', $family->id)
                ->whereNull('ended_at')
                ->update(['ended_at' => now()]);
            $family->badges()->update(['family_id' => null]);
            $family->delete();
        });

        return redirect()->route('admin.badge-families')->with('status', 'La familia fue eliminada; sus insignias quedaron independientes y el historial se conservó.');
    }

    public function linkBadge(Request $request, BadgeFamily $family, EvaluateBadgeFamilies $evaluator): RedirectResponse
    {
        $input = $request->validate(['badge_id' => ['required', 'integer', 'exists:badges,id']]);
        $badge = Badge::query()->whereKey($input['badge_id'])->firstOrFail();
        abort_unless(in_array($badge->rule_type, BadgeConditionCatalog::familyKeys(), true), 422, 'Solo se pueden vincular insignias numéricas progresivas.');
        abort_unless($badge->rule_type === $family->rule_type, 422, 'La insignia no usa la condición heredada por la familia.');
        abort_if($badge->family_id !== null, 422, 'La insignia ya pertenece a una familia.');
        abort_if($badge->rule_value === null, 422, 'La insignia necesita una cantidad requerida.');
        abort_if($family->badges()->where('rule_value', $badge->rule_value)->exists(), 422, 'Ya existe un nivel con esa cantidad.');

        DB::transaction(function () use ($badge, $family): void {
            $assignments = DB::table('badge_user')->where('badge_id', $badge->id)->get();
            $badge->update([
                'family_id' => $family->id,
                'rule_type' => $family->rule_type,
                'is_permanent' => $family->is_permanent,
            ]);
            DB::table('badge_user')->where('badge_id', $badge->id)->update(['family_id' => $family->id, 'source' => 'family']);
            foreach ($assignments as $assignment) {
                DB::table('badge_award_histories')->insert([
                    'family_id' => $family->id,
                    'badge_id' => $badge->id,
                    'user_id' => $assignment->user_id,
                    'action' => 'awarded',
                    'source' => 'family',
                    'occurred_at' => now(),
                    'metadata' => json_encode(['reason' => 'badge_linked'], JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
        $evaluator->forFamily($family->fresh());

        return back()->with('status', 'La insignia fue vinculada como nivel de la familia.');
    }

    public function unlinkBadge(BadgeFamily $family, Badge $badge): RedirectResponse
    {
        abort_unless($badge->family_id === $family->id, 404);
        DB::transaction(function () use ($badge): void {
            $badge->update(['family_id' => null, 'is_permanent' => false]);
            DB::table('badge_user')->where('badge_id', $badge->id)->update(['family_id' => null, 'source' => 'condition']);
        });

        return back()->with('status', 'La insignia quedó independiente.');
    }

    /** @return array<string, string> */
    private function conditions(): array
    {
        return collect(BadgeConditionCatalog::familyKeys())
            ->mapWithKeys(fn (string $key): array => [$key => BadgeConditionCatalog::get($key)['label']])
            ->all();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?BadgeFamily $family = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('badge_families', 'name')->ignore($family)],
            'description' => ['required', 'string', 'max:1000'],
            'rule_type' => ['required', Rule::in(BadgeConditionCatalog::familyKeys())],
            'is_active' => ['nullable', 'boolean'],
            'is_permanent' => ['nullable', 'boolean'],
            'notifications_enabled' => ['nullable', 'boolean'],
        ]);
    }
}
