<?php

namespace App\Http\Controllers;

use App\Actions\ChangeAccountStatus;
use App\Actions\EvaluateBadgeConditions;
use App\Actions\NotifyBadgeAward;
use App\Actions\SyncRoleBadges;
use App\Models\Badge;
use App\Models\Post;
use App\Models\Role;
use App\Models\RoleColor;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class StaffUserController extends Controller
{
    public const STATES = ['active' => 'Activas', 'pending' => 'Pendientes de verificación', 'suspended' => 'Suspendidas', 'disabled' => 'Deshabilitadas'];

    public function index(Request $request): View
    {
        $admin = $request->user()->isAdministrator();
        $roles = Role::labels();
        $input = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', Rule::in(array_keys(self::STATES))],
            'role' => ['nullable', Rule::in(array_keys($roles))],
        ]);
        $users = User::query();
        if (! $admin) {
            $users->where('role', User::ROLE_USER);
        } elseif (isset($input['role'])) {
            $users->where('role', $input['role']);
        }

        if (isset($input['q'])) {
            $term = '%'.$input['q'].'%';
            $users->where(function (Builder $query) use ($admin, $term): void {
                $query->whereLike('username', $term)->orWhereLike('name', $term);
                if ($admin) {
                    $query->orWhereLike('email', $term);
                }
            });
        }
        match ($input['state'] ?? null) {
            'active' => $users->whereNull('disabled_at')->whereNotNull('email_verified_at')
                ->where(fn (Builder $status) => $status->whereNull('suspended_until')->orWhere('suspended_until', '<=', now())),
            'pending' => $users->whereNull('email_verified_at'),
            'disabled' => $users->whereNotNull('disabled_at'),
            'suspended' => $users->where('suspended_until', '>', now()),
            default => $users,
        };

        return view('admin.users', [
            'users' => $users->with('roles')->orderBy('username')->paginate(20)->withQueryString(),
            'admin' => $admin,
            'roles' => $roles,
            'states' => self::STATES,
        ]);
    }

    public function edit(Request $request, User $user): View
    {
        $admin = $request->user()->isAdministrator();
        if (! $admin) {
            Gate::authorize('suspend', $user);
        }
        $user->load('badges');

        return view('admin.user', [
            'target' => $user,
            'admin' => $admin,
            'roles' => Role::query()->orderBy('label')->pluck('label', 'name')->all(),
            'permissions' => User::PARTICIPATION_PERMISSIONS,
            'badges' => Badge::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.user-create', ['roles' => Role::query()->orderBy('label')->pluck('label', 'name')->all()]);
    }

    public function roles(): View
    {
        return view('admin.roles', ['roleColors' => RoleColor::palette()]);
    }

    public function updateRoleColor(Request $request, string $role): RedirectResponse
    {
        abort_unless(array_key_exists($role, User::ROLE_LABELS), 404);
        $input = $request->validate(['color' => ['required', 'regex:/\A#[0-9a-fA-F]{6}\z/']]);

        Role::query()->where('name', $role)->update(['color' => $input['color']]);
        RoleColor::updateOrCreate(['role' => $role], ['color' => $input['color']]);
        RoleColor::clearPaletteCache();

        return back()->with('status', 'El color del rol fue actualizado.');
    }

    public function assignBadge(Request $request, User $user, NotifyBadgeAward $notify): RedirectResponse
    {
        $input = $request->validate([
            'badge_ids' => ['required', 'array', 'list', 'min:1'],
            'badge_ids.*' => ['required', 'integer', 'distinct', 'exists:badges,id'],
        ]);
        $badges = Badge::query()
            ->whereIn('id', $input['badge_ids'])
            ->where('is_active', true)
            ->get();
        abort_if($badges->contains(fn (Badge $badge): bool => $badge->family_id !== null), 422, 'Las insignias de una familia se otorgan automáticamente por nivel.');
        $awards = [];
        foreach ($badges as $badge) {
            $awards[$badge->id] = [
                'awarded_by' => $request->user()->id,
                'awarded_at' => now(),
                'source' => 'manual',
            ];
        }
        $changes = $user->badges()->syncWithoutDetaching($awards);
        foreach ($changes['attached'] as $badgeId) {
            $badge = $badges->firstWhere('id', $badgeId);
            if ($badge !== null) {
                $notify->forUser($user, $badge);
            }
        }

        return back()->with('status', $badges->count().' insignias agregadas a la cuenta.');
    }

    public function removeBadge(Request $request, User $user, Badge $badge): RedirectResponse
    {
        $user->badges()->detach($badge);

        return back()->with('status', 'La insignia fue retirada de la cuenta.');
    }

    public function store(Request $request, SyncRoleBadges $syncRoleBadges, EvaluateBadgeConditions $badgeConditions): RedirectResponse
    {
        $input = $request->validate([
            'name' => ['required', 'string', 'max:22'],
            'username' => ['required', 'string', 'min:3', 'max:12', 'regex:/\A[a-z0-9][a-z0-9_-]*\z/', 'not_regex:/\Alegacy-/', 'unique:users'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'max:64', 'confirmed', Password::defaults()],
            'role' => ['required', Rule::in(array_keys(Role::labels()))],
        ]);
        $input['username'] = Str::lower($input['username']);
        $input['email'] = Str::lower($input['email']);

        $user = User::create([
            'name' => $input['name'],
            'username' => $input['username'],
            'email' => $input['email'],
            'password' => $input['password'],
        ]);
        $user->forceFill([
            'role' => $input['role'],
            'email_verified_at' => now(),
        ])->save();
        $user->syncRoles([$input['role']]);
        $syncRoleBadges->forUser($user->fresh());
        $badgeConditions->forUser($user->fresh(), ['account_number']);

        return redirect()->route('admin.users.edit', $user)->with('status', 'La cuenta fue creada correctamente.');
    }

    public function update(Request $request, User $user, ChangeAccountStatus $accounts): RedirectResponse
    {
        $input = $request->validate([
            'action' => ['required', Rule::in(['suspend', 'lift', 'disable', 'enable', 'role', 'permissions'])],
            'reason' => ['required', 'string', 'max:1500'],
            'hours' => ['nullable', 'required_if:action,suspend', 'integer', 'min:1', 'max:8760'],
            'role' => ['nullable', 'required_if:action,role', Rule::in(array_keys(Role::labels()))],
            'permissions' => ['nullable', 'array', 'list'],
            'permissions.*' => ['required', 'distinct', Rule::in(array_keys(User::PARTICIPATION_PERMISSIONS))],
        ]);
        $accounts->apply($request->user(), $user, $input['action'], $input['reason'], [
            'hours' => $request->integer('hours'),
            'role' => $request->string('role')->toString(),
            'permissions' => $input['permissions'] ?? [],
        ]);

        return back()->with('status', 'Se modificó la cuenta y se registró el cambio.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->is($user), 403, 'No puedes eliminar tu propia cuenta.');
        $input = $request->validate(['reason' => ['required', 'string', 'max:1500']]);

        DB::transaction(function () use ($request, $user, $input): void {
            foreach (Post::withTrashed()->where('author_id', $user->id)->lazyById(100) as $post) {
                $post->forceDelete();
            }
            DB::table('answers')->where('author_id', $user->id)->delete();
            DB::table('comments')->where('author_id', $user->id)->delete();
            DB::table('media_uploads')->where('user_id', $user->id)->delete();
            DB::table('reports')->where('reporter_id', $user->id)->delete();
            DB::table('moderation_actions')->where('actor_id', $user->id)->delete();
            DB::table('notifications')->where('notifiable_type', User::class)->where('notifiable_id', $user->id)->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete();
            DB::table('moderation_actions')->insert([
                'actor_id' => $request->user()->id,
                'target_type' => 'user',
                'target_id' => $user->id,
                'action' => 'remove',
                'reason' => $input['reason'],
                'created_at' => now(),
            ]);
        }, 3);

        return redirect()->route('admin.users')->with('status', 'La cuenta y su contenido fueron eliminados definitivamente.');
    }

    public function bulkUpdate(Request $request, ChangeAccountStatus $accounts): RedirectResponse
    {
        $input = $request->validate([
            'selected' => ['required', 'array', 'list', 'min:1'],
            'selected.*' => ['required', 'integer', 'distinct'],
            'action' => ['required', Rule::in(['suspend', 'lift', 'disable', 'enable'])],
            'reason' => ['required', 'string', 'max:1500'],
            'hours' => ['nullable', 'required_if:action,suspend', 'integer', 'min:1', 'max:8760'],
        ]);
        $options = ['hours' => $request->integer('hours'), 'role' => '', 'permissions' => []];

        foreach (User::query()->whereIn('id', $input['selected'])->get() as $user) {
            $accounts->apply($request->user(), $user, $input['action'], $input['reason'], $options);
        }

        return back()->with('status', count($input['selected']).' cuentas actualizadas.');
    }
}
