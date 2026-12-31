<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('admin.roles', [
            'roles' => Role::query()->withCount(['users', 'permissions'])->orderBy('sort_order')->orderBy('id')->get(),
            'permissionGroups' => Role::PERMISSION_GROUPS,
        ]);
    }

    public function create(): View
    {
        return view('admin.role-create', [
            'role' => new Role([
                'color' => '#0757b5',
                'post_color' => null,
                'post_color_enabled' => false,
            ]),
            'permissionGroups' => Role::PERMISSION_GROUPS,
            ...$this->previewData(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $input = $this->validated($request);
        $role = Role::create($this->attributes($input, isNewRole: true) + ['sort_order' => (int) Role::query()->max('sort_order') + 1]);
        $role->syncPermissions($input['permissions'] ?? []);

        return redirect()->route('admin.roles')->with('status', 'El rol fue creado correctamente.');
    }

    public function edit(Role $role): View
    {
        return view('admin.role-create', [
            'role' => $role->load('permissions'),
            'permissionGroups' => Role::PERMISSION_GROUPS,
            ...$this->previewData(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $input = $this->validated($request, $role);
        $role->update($this->attributes($input));
        $role->syncPermissions($input['permissions'] ?? []);

        return redirect()->route('admin.roles')->with('status', 'El rol fue actualizado correctamente.');
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        $request->validate(['reason' => ['required', 'string', 'max:1500']]);
        abort_if(in_array($role->name, [User::ROLE_USER, User::ROLE_MODERATOR, User::ROLE_ADMINISTRATOR], true), 422, 'Los roles base no se pueden eliminar.');

        DB::transaction(function () use ($role): void {
            User::whereHas('roles', fn (Builder $query) => $query->whereKey($role->id))
                ->eachById(function (User $user): void {
                    $user->forceFill(['role' => User::ROLE_USER])->save();
                    $user->syncRoles([User::ROLE_USER]);
                }, 100, 'users.id', 'id');

            $role->delete();
        });

        return redirect()->route('admin.roles')->with('status', 'El rol fue eliminado.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'role_ids' => ['required', 'array', 'list', 'min:1'],
            'role_ids.*' => ['required', 'integer', 'distinct', 'exists:roles,id'],
        ]);

        abort_unless(Role::query()->whereIn('id', $input['role_ids'])->count() === count($input['role_ids']), 422, 'La lista de roles no es válida.');

        DB::transaction(function () use ($input): void {
            foreach ($input['role_ids'] as $index => $roleId) {
                Role::query()->whereKey($roleId)->update(['sort_order' => $index]);
            }
        });

        return back()->with('status', 'La jerarquía de roles fue guardada.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Role $role = null): array
    {
        $nameRule = Rule::unique('roles', 'name');
        if ($role?->exists) {
            $nameRule->ignore($role);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:80', 'regex:/\A[a-z0-9][a-z0-9_-]*\z/', $nameRule],
            'label' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:1000'],
            'color' => ['required', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
            'post_color_enabled' => ['nullable', 'boolean'],
            'post_color' => ['nullable', 'required_if:post_color_enabled,1', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
            'permissions' => ['nullable', 'array', 'list'],
            'permissions.*' => ['string', 'distinct', Rule::in(array_keys(array_merge(...array_column(Role::PERMISSION_GROUPS, 'permissions'))))],
        ]);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function attributes(array $input, bool $isNewRole = false): array
    {
        $postColor = $input['post_color'] ?? null;

        return [
            'name' => Str::lower($input['name']),
            'label' => Str::squish($input['label']),
            'description' => $input['description'] ?? null,
            'color' => $input['color'],
            'post_color_enabled' => (bool) ($input['post_color_enabled'] ?? false)
                || ($isNewRole && is_string($postColor) && $postColor !== ''),
            'post_color' => $postColor,
            'guard_name' => 'web',
        ];
    }

    /**
     * @return array{previewUser: User|null, previewPost: Post|null}
     */
    private function previewData(): array
    {
        $previewUser = User::query()
            ->where('username', 'joseprieto')
            ->withCount('followers')
            ->with(['badges' => fn ($badges) => $badges->where('is_active', true)->orderBy('sort_order')->orderBy('id')])
            ->first();

        if (! $previewUser) {
            return ['previewUser' => null, 'previewPost' => null];
        }

        return [
            'previewUser' => $previewUser,
            'previewPost' => Post::visible()
                ->whereBelongsTo($previewUser, 'author')
                ->with(['category', 'tags'])
                ->latest('id')
                ->first(),
        ];
    }
}
