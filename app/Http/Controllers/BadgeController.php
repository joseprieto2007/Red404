<?php

namespace App\Http\Controllers;

use App\Actions\SyncMetricBadges;
use App\Actions\SyncRoleBadges;
use App\Models\Badge;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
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

    public function create(): View
    {
        return view('admin.badge-create', ['roles' => Role::labels(), 'metrics' => Badge::METRICS]);
    }

    public function store(Request $request, SyncRoleBadges $syncRoleBadges, SyncMetricBadges $syncMetricBadges): RedirectResponse
    {
        $input = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:badges,name'],
            'description' => ['required_unless:rule_type,metric', 'nullable', 'string', 'max:1000'],
            'color' => ['required_unless:rule_type,metric', 'nullable', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
            'icon_svg' => ['nullable', 'string', 'max:100000'],
            'icon_file' => ['nullable', 'file', 'mimes:svg,svg+xml,webp', 'max:1024'],
            'rule_type' => ['required', Rule::in(array_keys(Badge::RULE_TYPES))],
            'rule_values' => ['nullable', 'required_if:rule_type,role', 'array', 'list', 'min:1'],
            'rule_values.*' => ['required', 'distinct', Rule::in(array_keys(Role::labels()))],
            'metric' => ['required_if:rule_type,metric', Rule::in(array_keys(Badge::METRICS))],
            'levels' => ['required_if:rule_type,metric', 'array', 'list', 'min:1', 'max:20'],
            'levels.*.threshold' => ['required_if:rule_type,metric', 'integer', 'min:1', 'distinct'],
            'levels.*.name' => ['required_if:rule_type,metric', 'string', 'max:100', 'distinct'],
            'levels.*.color' => ['required_if:rule_type,metric', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
            'levels.*.legend' => ['required_if:rule_type,metric', 'string', 'max:1000'],
            'levels.*.icon_svg' => ['nullable', 'string', 'max:100000'],
            'levels.*.icon_file' => ['nullable', 'file', 'mimes:svg,svg+xml,webp', 'max:1024'],
        ]);
        $iconFile = $request->file('icon_file');
        $iconPath = null;
        $svg = '';
        [$svg, $iconPath] = $this->prepareIcon($iconFile, $input['icon_svg'] ?? null);

        $badges = DB::transaction(function () use ($input, $request, $svg, $iconPath): Collection {
            $sortOrder = (int) Badge::query()->max('sort_order') + 1;
            $levels = $input['rule_type'] === 'metric'
                ? $input['levels']
                : [['name' => $input['name'], 'threshold' => null, 'color' => $input['color'], 'legend' => $input['description'], 'icon_svg' => null, 'icon_file' => null]];
            /** @var array<int, array{name: string, threshold: int|null, color: string, legend: string, icon_svg: string|null, icon_file: UploadedFile|null}> $levels */
            $group = $input['rule_type'] === 'metric' ? (string) Str::uuid() : null;

            return collect($levels)->values()->map(function (array $level, int $index) use ($input, $request, $svg, $iconPath, $sortOrder, $group): Badge {
                $number = $index + 1;
                $levelFile = $input['rule_type'] === 'metric'
                    ? $request->file("levels.{$index}.icon_file")
                    : null;
                [$levelSvg, $levelIconPath] = $levelFile instanceof UploadedFile || trim((string) ($level['icon_svg'] ?? '')) !== ''
                    ? $this->prepareIcon($levelFile, $level['icon_svg'] ?? null)
                    : [$svg, $iconPath];
                $name = $input['rule_type'] === 'metric' ? $level['name'] : $input['name'];

                return Badge::create([
                    'name' => $name,
                    'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
                    'description' => $input['rule_type'] === 'metric' ? $level['legend'] : $input['description'],
                    'color' => $input['rule_type'] === 'metric' ? $level['color'] : $input['color'],
                    'icon_svg' => $levelSvg,
                    'icon_path' => $levelIconPath,
                    'is_active' => true,
                    'rule_type' => $input['rule_type'],
                    'rule_value' => null,
                    'rule_values' => $input['rule_type'] === 'role' ? $input['rule_values'] : null,
                    'level_group' => $group,
                    'level' => $group === null ? null : $number,
                    'metric' => $group === null ? null : $input['metric'],
                    'threshold' => $level['threshold'],
                    'legend' => $input['rule_type'] === 'metric' ? $level['legend'] : null,
                    'sort_order' => $sortOrder + $index,
                ]);
            });
        });
        foreach ($badges as $badge) {
            if ($badge->rule_type === 'role') {
                $syncRoleBadges->forBadge($badge);
            }
        }
        if ($input['rule_type'] === 'metric') {
            $syncMetricBadges->all();
        }

        return redirect()->route('admin.badges')->with('status', $badges->count() > 1
            ? "La progresión fue creada con {$badges->count()} niveles."
            : 'La insignia fue creada correctamente.');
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
        $levels = $badge->level_group === null
            ? collect([$badge])
            : Badge::query()->where('level_group', $badge->level_group)->orderBy('level')->orderBy('id')->get();

        return view('admin.badge-manage', ['badge' => $badge, 'levels' => $levels, 'roles' => Role::labels(), 'metrics' => Badge::METRICS]);
    }

    public function update(Request $request, Badge $badge, SyncRoleBadges $syncRoleBadges, SyncMetricBadges $syncMetricBadges): RedirectResponse
    {
        $input = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('badges', 'name')->ignore($badge)],
            'description' => ['required_unless:rule_type,metric', 'nullable', 'string', 'max:1000'],
            'color' => ['required_unless:rule_type,metric', 'nullable', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
            'icon_svg' => ['nullable', 'string', 'max:100000'],
            'icon_file' => ['nullable', 'file', 'mimes:svg,svg+xml,webp', 'max:1024'],
            'is_active' => ['nullable', 'boolean'],
            'rule_type' => ['required', Rule::in(array_keys(Badge::RULE_TYPES))],
            'rule_values' => ['nullable', 'required_if:rule_type,role', 'array', 'list', 'min:1'],
            'rule_values.*' => ['required', 'distinct', Rule::in(array_keys(Role::labels()))],
            'metric' => ['required_if:rule_type,metric', Rule::in(array_keys(Badge::METRICS))],
            'threshold' => ['nullable', 'integer', 'min:1'],
            'legend' => ['nullable', 'string', 'max:1000'],
            'levels' => ['required_if:rule_type,metric', 'array', 'list', 'min:1', 'max:20'],
            'levels.*.id' => ['nullable', 'integer', 'exists:badges,id'],
            'levels.*.name' => ['required_if:rule_type,metric', 'string', 'max:100', 'distinct'],
            'levels.*.threshold' => ['required_if:rule_type,metric', 'integer', 'min:1', 'distinct'],
            'levels.*.color' => ['required_if:rule_type,metric', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
            'levels.*.legend' => ['required_if:rule_type,metric', 'string', 'max:1000'],
            'levels.*.icon_svg' => ['nullable', 'string', 'max:100000'],
            'levels.*.icon_file' => ['nullable', 'file', 'mimes:svg,svg+xml,webp', 'max:1024'],
        ]);
        if ($input['rule_type'] === 'metric') {
            $this->updateMetricFamily($request, $badge, $input);
            $syncMetricBadges->all();

            return redirect()->route('admin.badges')->with('status', 'La familia de insignias fue actualizada correctamente.');
        }
        $iconFile = $request->file('icon_file');
        $previousIconPath = $badge->icon_path;
        $newIconPath = null;

        $badge->fill([
            'name' => $input['name'],
            'color' => $input['color'],
            'is_active' => $request->boolean('is_active'),
            'rule_type' => $input['rule_type'],
            'rule_value' => null,
            'rule_values' => $input['rule_type'] === 'role' ? $input['rule_values'] : null,
            'metric' => null,
            'threshold' => null,
            'legend' => null,
            'level_group' => null,
            'level' => null,
            'description' => $input['description'],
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
        if ($previousIconPath !== null && ($newIconPath !== null || $badge->icon_path === null)
            && ! Badge::query()->where('icon_path', $previousIconPath)->where('id', '!=', $badge->id)->exists()) {
            Storage::disk('local')->delete($previousIconPath);
        }
        if ($badge->wasChanged(['is_active', 'rule_type', 'rule_value', 'rule_values'])) {
            $syncRoleBadges->forBadge($badge);
        }
        if ($badge->rule_type === 'metric') {
            $syncMetricBadges->all();
        }

        return redirect()->route('admin.badges')->with('status', 'La insignia fue actualizada correctamente.');
    }

    public function destroy(Request $request, Badge $badge): RedirectResponse
    {
        $request->validate(['reason' => ['required', 'string', 'max:1500']]);
        $iconPath = $badge->icon_path;
        $badge->delete();
        if ($iconPath !== null && ! Badge::query()->where('icon_path', $iconPath)->where('id', '!=', $badge->id)->exists()) {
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

    /**
     * @param  array<string, mixed>  $input
     */
    private function updateMetricFamily(Request $request, Badge $badge, array $input): void
    {
        /** @var array<int, array{id: int|null, name: string, threshold: int, color: string, legend: string, icon_svg?: string|null}> $levels */
        $levels = array_values($input['levels']);
        $group = $badge->level_group ?? (string) Str::uuid();
        $family = $badge->level_group === null
            ? collect([$badge])
            : Badge::query()->where('level_group', $badge->level_group)->get();
        $keptIds = [];

        foreach ($levels as $index => $level) {
            $levelBadge = isset($level['id'])
                ? Badge::query()->whereKey($level['id'])->where('level_group', $badge->level_group)->firstOrFail()
                : new Badge;
            $levelFile = $request->file("levels.{$index}.icon_file");
            $iconSvg = $levelBadge->icon_svg;
            $iconPath = $levelBadge->icon_path;
            if ($levelFile instanceof UploadedFile || trim((string) ($level['icon_svg'] ?? '')) !== '') {
                [$iconSvg, $iconPath] = $this->prepareIcon($levelFile, $level['icon_svg'] ?? null);
            } elseif (! $levelBadge->exists && $family->first() !== null) {
                $iconSvg = $family->first()->icon_svg;
                $iconPath = $family->first()->icon_path;
            }

            $levelBadge->fill([
                'name' => $level['name'],
                'slug' => $levelBadge->slug ?? Str::slug($level['name']).'-'.Str::lower(Str::random(6)),
                'description' => $level['legend'],
                'color' => $level['color'],
                'icon_svg' => $iconSvg,
                'icon_path' => $iconPath,
                'is_active' => $request->boolean('is_active'),
                'rule_type' => 'metric',
                'rule_value' => null,
                'rule_values' => null,
                'level_group' => $group,
                'level' => $index + 1,
                'metric' => $input['metric'],
                'threshold' => $level['threshold'],
                'legend' => $level['legend'],
            ]);
            $levelBadge->save();
            $keptIds[] = $levelBadge->id;
        }

        Badge::query()
            ->where('level_group', $group)
            ->whereNotIn('id', $keptIds)
            ->get()
            ->each(function (Badge $removed): void {
                $removed->delete();
            });
    }

    /** @return array{0: string, 1: string|null} */
    private function prepareIcon(?UploadedFile $file, ?string $svgSource): array
    {
        if ($file?->getMimeType() === 'image/webp') {
            $path = $file->store('badges', 'local');
            abort_unless(is_string($path), 500, 'No se pudo guardar el icono.');

            return ['', $path];
        }

        $svg = trim((string) ($file?->get() ?? $svgSource ?? ''));

        return [$svg === '' ? '' : $this->sanitizeSvg($svg), null];
    }
}
