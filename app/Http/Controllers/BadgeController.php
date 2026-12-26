<?php

namespace App\Http\Controllers;

use App\Models\Badge;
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
        return view('admin.badges', ['badges' => Badge::query()->withCount('users')->orderBy('name')->paginate(20)]);
    }

    public function create(): View
    {
        return view('admin.badge-create');
    }

    public function store(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:badges,name'],
            'description' => ['required', 'string', 'max:1000'],
            'color' => ['required', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
            'icon_svg' => ['nullable', 'string', 'max:100000'],
            'icon_file' => ['nullable', 'file', 'mimes:svg,svg+xml', 'max:1024'],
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
        ]);

        return redirect()->route('admin.badges')->with('status', 'La insignia fue creada correctamente.');
    }

    public function edit(Badge $badge): View
    {
        return view('admin.badge-manage', ['badge' => $badge]);
    }

    public function update(Request $request, Badge $badge): RedirectResponse
    {
        $input = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('badges', 'name')->ignore($badge)],
            'description' => ['required', 'string', 'max:1000'],
            'color' => ['required', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
            'icon_svg' => ['nullable', 'string', 'max:100000'],
            'icon_file' => ['nullable', 'file', 'mimes:svg,svg+xml', 'max:1024'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $svgSource = $request->file('icon_file')?->get() ?? ($input['icon_svg'] ?? null);

        $badge->fill([
            'name' => $input['name'],
            'description' => $input['description'],
            'color' => $input['color'],
            'is_active' => $request->boolean('is_active'),
        ]);
        if ($svgSource !== null && trim($svgSource) !== '') {
            $badge->icon_svg = $this->sanitizeSvg($svgSource);
        }
        $badge->save();

        return redirect()->route('admin.badges')->with('status', 'La insignia fue actualizada correctamente.');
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
