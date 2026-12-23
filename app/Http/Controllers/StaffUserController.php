<?php

namespace App\Http\Controllers;

use App\Actions\ChangeAccountStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffUserController extends Controller
{
    public const STATES = ['active' => 'Activas', 'pending' => 'Pendientes de verificación', 'suspended' => 'Suspendidas', 'disabled' => 'Deshabilitadas'];

    public function index(Request $request): View
    {
        $admin = $request->user()->isAdministrator();
        $input = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', Rule::in(array_keys(self::STATES))],
            'role' => ['nullable', Rule::in(array_keys(User::ROLE_LABELS))],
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
            'users' => $users->orderBy('username')->paginate(20)->withQueryString(),
            'admin' => $admin,
            'roles' => User::ROLE_LABELS,
            'states' => self::STATES,
        ]);
    }

    public function edit(Request $request, User $user): View
    {
        $admin = $request->user()->isAdministrator();
        if (! $admin) {
            Gate::authorize('suspend', $user);
        }

        return view('admin.user', [
            'target' => $user,
            'admin' => $admin,
            'roles' => User::ROLE_LABELS,
            'permissions' => User::PARTICIPATION_PERMISSIONS,
        ]);
    }

    public function update(Request $request, User $user, ChangeAccountStatus $accounts): RedirectResponse
    {
        $input = $request->validate([
            'action' => ['required', Rule::in(['suspend', 'lift', 'disable', 'enable', 'role', 'permissions'])],
            'reason' => ['required', 'string', 'max:1500'],
            'hours' => ['nullable', 'required_if:action,suspend', 'integer', 'min:1', 'max:8760'],
            'role' => ['nullable', 'required_if:action,role', Rule::in(array_keys(User::ROLE_LABELS))],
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
}
