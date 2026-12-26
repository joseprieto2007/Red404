<?php

namespace App\Http\Controllers;

use App\Actions\SyncRoleBadges;
use App\Models\Badge;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BadgeController extends Controller
{
    public function index(): View
    {
        return view('admin.badges', ['badges' => Badge::query()->withCount('users')->orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function create(): View
    {
        return view('admin.badge-create', ['roles' => Role::labels()]);
    }

    public function store(Request $request, SyncRoleBadges $syncRoleBadges): RedirectResponse
    {
        $input = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:badges,name'],
            'description' => ['required', 'string', 'max:1000'],
            'color' => ['required', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
            'icon_svg' => ['nullable', 'string', 'max:100000'],
            'icon_file' => ['nullable', 'file', 'mimes:svg,svg+xml', 'max:1024'],
            'rule_type' => ['required', Rule::in(array_keys(Badge::RULE_TYPES))],
            'rule_values' => ['nullable', 'required_if:rule_type,role', 'array', 'list', 'min:1'],
            'rule_values.*' => ['required', 'distinct', Rule::in(array_keys(Role::labels()))],
        ]);
        $svgSource = $request->file('icon_file')?->get() ?? $input['icon_svg'] ?? '';
        $svg = $this->sanitizeSvg($svgSource);

        Badge::create([
            'name' => $input['name'],
            'slug' => Str::slug($input['name']).'-'.Str::lower(Str::random(6)),
            'description' => $input['description'],
            'color' => $input['color'],
            'icon_svg' => $svg,
            'is_active' => true,
            'rule_type' => $input['rule_type'],
            'rule_value' => null,
            'rule_values' => $input['rule_type'] === 'role' ? $input['rule_values'] : null,
            'sort_order' => (int) Badge::query()->max('sort_order') + 1,
        ]);
        $syncRoleBadges->all();

        return redirect()->route('admin.badges')->with('status', 'La insignia fue creada correctamente.');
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
        return view('admin.badge-manage', ['badge' => $badge, 'roles' => Role::labels()]);
    }

    public function update(Request $request, Badge $badge, SyncRoleBadges $syncRoleBadges): RedirectResponse
    {
        $input = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('badges', 'name')->ignore($badge)],
            'description' => ['required', 'string', 'max:1000'],
            'color' => ['required', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
            'icon_svg' => ['nullable', 'string', 'max:100000'],
            'icon_file' => ['nullable', 'file', 'mimes:svg,svg+xml', 'max:1024'],
            'is_active' => ['nullable', 'boolean'],
            'rule_type' => ['required', Rule::in(array_keys(Badge::RULE_TYPES))],
            'rule_values' => ['nullable', 'required_if:rule_type,role', 'array', 'list', 'min:1'],
            'rule_values.*' => ['required', 'distinct', Rule::in(array_keys(Role::labels()))],
        ]);
        $svgSource = $request->file('icon_file')?->get() ?? ($input['icon_svg'] ?? null);

        $badge->fill([
            'name' => $input['name'],
            'description' => $input['description'],
            'color' => $input['color'],
            'is_active' => $request->boolean('is_active'),
            'rule_type' => $input['rule_type'],
            'rule_value' => null,
            'rule_values' => $input['rule_type'] === 'role' ? $input['rule_values'] : null,
        ]);
        if ($svgSource !== null && trim($svgSource) !== '') {
            $badge->icon_svg = $this->sanitizeSvg($svgSource);
        }
        $badge->save();
        $syncRoleBadges->all();

        return redirect()->route('admin.badges')->with('status', 'La insignia fue actualizada correctamente.');
    }

    public function destroy(Request $request, Badge $badge): RedirectResponse
    {
        $request->validate(['reason' => ['required', 'string', 'max:1500']]);
        $badge->delete();

        return redirect()->route('admin.badges')->with('status', 'La insignia y sus vínculos fueron eliminados.');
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
