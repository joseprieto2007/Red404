<?php

namespace App\Http\Controllers;

use App\Actions\EvaluateBadgeConditions;
use App\Actions\SyncRoleBadges;
use App\Models\Badge;
use App\Models\BadgeFamily;
use App\Models\Role;
use App\Support\BadgeConditionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BadgeController extends Controller
{
    public function index(): View
    {
        return view('admin.badges', ['badges' => Badge::query()->withCount('users')->orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function create(Request $request): View
    {
        $family = $request->integer('family') > 0
            ? BadgeFamily::query()->whereKey($request->integer('family'))->firstOrFail()
            : null;

        return view('admin.badge-create', ['roles' => Role::labels(), 'conditions' => BadgeConditionCatalog::grouped(), 'family' => $family]);
    }

    public function store(Request $request, SyncRoleBadges $syncRoleBadges, EvaluateBadgeConditions $evaluator): RedirectResponse
    {
        $input = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:badges,name'],
            'description' => ['required', 'string', 'max:1000'],
            'color' => ['required', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
            'icon_svg' => ['nullable', 'string', 'max:100000'],
            'icon_file' => ['nullable', 'file', 'mimes:svg,svg+xml,webp', 'max:1024'],
            'rule_type' => ['required', Rule::in(array_keys(BadgeConditionCatalog::labels()))],
            'rule_values' => ['nullable', 'required_if:rule_type,role', 'array', 'list', 'min:1'],
            'rule_values.*' => ['required', 'distinct', Rule::in(array_keys(Role::labels()))],
            'rule_value' => [Rule::when(
                in_array($request->input('rule_type'), BadgeConditionCatalog::numericKeys(), true),
                ['required', 'integer', 'min:1'],
                ['nullable'],
            )],
            'is_permanent' => ['nullable', 'boolean'],
            'family_id' => ['nullable', 'integer', 'exists:badge_families,id'],
        ]);
        $family = isset($input['family_id'])
            ? BadgeFamily::query()->whereKey($input['family_id'])->firstOrFail()
            : null;
        if ($family !== null) {
            $input['rule_type'] = $family->rule_type;
            if (! isset($input['rule_value']) || (int) $input['rule_value'] < 1) {
                throw ValidationException::withMessages(['rule_value' => 'El nivel necesita una cantidad requerida válida.']);
            }
            abort_if($family->badges()->where('rule_value', $input['rule_value'])->exists(), 422, 'Ya existe un nivel con esa cantidad en la familia.');
        }
        BadgeConditionCatalog::validateLegend($input['description'], $input['rule_type']);
        $iconFile = $request->file('icon_file');
        $iconPath = null;
        $svg = '';
        if ($iconFile?->getMimeType() === 'image/webp') {
            $iconPath = $iconFile->store('badges', 'local');
            abort_unless(is_string($iconPath), 500, 'No se pudo guardar el icono.');
        } else {
            $svgSource = $iconFile?->get() ?? $input['icon_svg'] ?? '';
            $svg = $this->sanitizeSvg($svgSource);
        }

        $badge = Badge::create([
            'name' => $input['name'],
            'slug' => Str::slug($input['name']).'-'.Str::lower(Str::random(6)),
            'description' => $input['description'],
            'color' => $input['color'],
            'icon_svg' => $svg,
            'icon_path' => $iconPath,
            'is_active' => true,
            'rule_type' => $input['rule_type'],
            'rule_value' => $input['rule_value'] ?? null,
            'rule_values' => $input['rule_type'] === 'role' ? $input['rule_values'] : null,
            'is_permanent' => in_array($input['rule_type'], BadgeConditionCatalog::numericKeys(), true)
                && ($family === null ? $request->boolean('is_permanent') : $family->is_permanent),
            'family_id' => $family?->id,
            'sort_order' => (int) Badge::query()->max('sort_order') + 1,
        ]);
        if ($badge->rule_type === 'role') {
            $syncRoleBadges->forBadge($badge);
        }
        if (in_array($badge->rule_type, BadgeConditionCatalog::numericKeys(), true)) {
            $evaluator->forBadge($badge);
        }

        return $family === null
            ? redirect()->route('admin.badges')->with('status', 'La insignia fue creada correctamente.')
            : redirect()->route('admin.badge-families.show', $family)->with('status', 'El nivel fue creado correctamente.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'badge_ids' => ['required', 'array', 'list', 'min:1'],
            'badge_ids.*' => ['required', 'integer', 'distinct', 'exists:badges,id'],
        ]);
        $badgeCount = Badge::query()->whereIn('id', $input['badge_ids'])->count();
        abort_unless($badgeCount === count($input['badge_ids']), 422, 'La lista de insignias no es válida.');

        foreach ($input['badge_ids'] as $index => $badgeId) {
            Badge::query()->whereKey($badgeId)->update(['sort_order' => $index]);
        }

        return back()->with('status', 'El orden de las insignias fue guardado.');
    }

    public function edit(Badge $badge): View
    {
        return view('admin.badge-manage', ['badge' => $badge, 'roles' => Role::labels(), 'conditions' => BadgeConditionCatalog::grouped(), 'family' => $badge->family]);
    }

    public function update(Request $request, Badge $badge, SyncRoleBadges $syncRoleBadges, EvaluateBadgeConditions $evaluator): RedirectResponse
    {
        $input = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('badges', 'name')->ignore($badge)],
            'description' => ['required', 'string', 'max:1000'],
            'color' => ['required', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
            'icon_svg' => ['nullable', 'string', 'max:100000'],
            'icon_file' => ['nullable', 'file', 'mimes:svg,svg+xml,webp', 'max:1024'],
            'is_active' => ['nullable', 'boolean'],
            'rule_type' => ['required', Rule::in(array_keys(BadgeConditionCatalog::labels()))],
            'rule_values' => ['nullable', 'required_if:rule_type,role', 'array', 'list', 'min:1'],
            'rule_values.*' => ['required', 'distinct', Rule::in(array_keys(Role::labels()))],
            'rule_value' => [Rule::when(
                in_array($request->input('rule_type'), BadgeConditionCatalog::numericKeys(), true),
                ['required', 'integer', 'min:1'],
                ['nullable'],
            )],
            'is_permanent' => ['nullable', 'boolean'],
        ]);
        $wasNumeric = in_array($badge->rule_type, BadgeConditionCatalog::numericKeys(), true);
        $family = $badge->family()->first();
        if ($family !== null) {
            $input['rule_type'] = $family->rule_type;
            if (! isset($input['rule_value']) || (int) $input['rule_value'] < 1) {
                throw ValidationException::withMessages(['rule_value' => 'El nivel necesita una cantidad requerida válida.']);
            }
            abort_if($family->badges()->where('rule_value', $input['rule_value'])->whereKeyNot($badge->id)->exists(), 422, 'Ya existe un nivel con esa cantidad en la familia.');
        }
        BadgeConditionCatalog::validateLegend($input['description'], $input['rule_type']);
        $iconFile = $request->file('icon_file');
        $previousIconPath = $badge->icon_path;
        $newIconPath = null;

        $badge->fill([
            'name' => $input['name'],
            'description' => $input['description'],
            'color' => $input['color'],
            'is_active' => $request->boolean('is_active'),
            'rule_type' => $input['rule_type'],
            'rule_value' => $input['rule_value'] ?? null,
            'rule_values' => $input['rule_type'] === 'role' ? $input['rule_values'] : null,
            'is_permanent' => in_array($input['rule_type'], BadgeConditionCatalog::numericKeys(), true)
                && ($family === null ? $request->boolean('is_permanent') : $family->is_permanent),
        ]);
        if ($iconFile?->getMimeType() === 'image/webp') {
            $newIconPath = $iconFile->store('badges', 'local');
            abort_unless(is_string($newIconPath), 500, 'No se pudo guardar el icono.');
            $badge->icon_svg = '';
            $badge->icon_path = $newIconPath;
        } elseif ($iconFile || trim($input['icon_svg'] ?? '') !== '') {
            $svgSource = $iconFile?->get() ?? $input['icon_svg'];
            $badge->icon_svg = $this->sanitizeSvg($svgSource);
            $badge->icon_path = null;
        }
        $badge->save();
        if ($previousIconPath !== null && ($newIconPath !== null || $badge->icon_path === null)) {
            Storage::disk('local')->delete($previousIconPath);
        }
        if ($wasNumeric && ! in_array($badge->rule_type, BadgeConditionCatalog::numericKeys(), true)) {
            DB::table('badge_user')->where('badge_id', $badge->id)->where('source', 'condition')->delete();
        }
        if ($badge->rule_type === 'role' && $badge->wasChanged(['is_active', 'rule_type', 'rule_value', 'rule_values'])) {
            $syncRoleBadges->forBadge($badge);
        }
        if (in_array($badge->rule_type, BadgeConditionCatalog::numericKeys(), true)) {
            $evaluator->forBadge($badge);
        }

        return redirect()->route('admin.badges')->with('status', 'La insignia fue actualizada correctamente.');
    }

    public function destroy(Request $request, Badge $badge): RedirectResponse
    {
        $request->validate(['reason' => ['required', 'string', 'max:1500']]);
        $iconPath = $badge->icon_path;
        $badge->delete();
        if ($iconPath !== null) {
            Storage::disk('local')->delete($iconPath);
        }

        return redirect()->route('admin.badges')->with('status', 'La insignia y sus vínculos fueron eliminados.');
    }

    public function icon(Badge $badge): StreamedResponse
    {
        abort_unless($badge->icon_path && Storage::disk('local')->exists($badge->icon_path), 404);

        return Storage::disk('local')->response($badge->icon_path, headers: [
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'Content-Type' => 'image/webp',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function sanitizeSvg(string $svg): string
    {
        $svg = trim($svg);
        if (! Str::startsWith(Str::lower($svg), '<svg')) {
            throw ValidationException::withMessages(['icon_svg' => 'El icono debe comenzar con un elemento SVG válido.']);
        }

        $svg = preg_replace('/<\s*(script|style|foreignObject)\b[^>]*>.*?<\s*\/\s*\1\s*>/is', '', $svg) ?? '';
        $svg = preg_replace('/\s+on[a-z]+\s*=\s*(["\']).*?\1/is', '', $svg) ?? '';
        $svg = preg_replace('/\s+(href|xlink:href)\s*=\s*(["\'])\s*(?!#).*?\2/is', '', $svg) ?? '';

        if ($svg === '' || ! Str::contains(Str::lower($svg), '</svg>')) {
            throw ValidationException::withMessages(['icon_svg' => 'El icono debe contener un SVG completo.']);
        }

        return $svg;
    }
}
