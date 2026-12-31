<?php

namespace App\Http\Controllers;

use App\Actions\ChangeAccountStatus;
use App\Models\Appeal;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AppealController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $input = $request->validate(['reason' => ['required', 'string', 'max:2000']]);
        $userId = $request->session()->get('account_status_user_id');
        $user = is_int($userId) ? User::query()->whereKey($userId)->first() : null;

        if (! $user instanceof User || ($user->disabled_at === null && $user->suspended_until?->isFuture() !== true)) {
            abort(403);
        }

        $existingAppeal = Appeal::query()->where('user_id', $user->id)->latest('id')->first();
        if ($existingAppeal) {
            return back()->with('appeal_status', $existingAppeal->status === Appeal::STATUS_REJECTED
                ? 'Tu apelación ya fue respondida: '.$existingAppeal->resolution
                : 'Ya tienes una apelación pendiente de revisión.');
        }

        Appeal::create([
            'user_id' => $user->id,
            'status' => Appeal::STATUS_PENDING,
            'reason' => $input['reason'],
        ]);

        return back()->with('appeal_status', 'Tu apelación fue enviada para revisión.');
    }

    public function index(Request $request): View
    {
        $input = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in([
                Appeal::STATUS_PENDING,
                Appeal::STATUS_ACCEPTED,
                Appeal::STATUS_REJECTED,
            ])],
        ]);
        $status = $input['status'] ?? Appeal::STATUS_PENDING;
        $appeals = Appeal::query()->with(['user', 'reviewer'])->where('status', $status);

        if (isset($input['q'])) {
            $term = '%'.$input['q'].'%';
            $appeals->where(fn ($query) => $query
                ->whereLike('reason', $term)
                ->orWhereHas('user', fn ($user) => $user->whereLike('username', $term)->orWhereLike('email', $term)));
        }

        return view('admin.appeals', [
            'appeals' => $appeals->latest('id')->paginate(15)->withQueryString(),
            'status' => $status,
            'statuses' => [
                Appeal::STATUS_PENDING => 'Pendientes',
                Appeal::STATUS_ACCEPTED => 'Aceptadas',
                Appeal::STATUS_REJECTED => 'Rechazadas',
            ],
        ]);
    }

    public function show(Appeal $appeal): View
    {
        return view('admin.appeal', [
            'appeal' => $appeal->load(['user', 'reviewer']),
            'statuses' => [
                Appeal::STATUS_PENDING => 'Pendiente',
                Appeal::STATUS_ACCEPTED => 'Aceptada',
                Appeal::STATUS_REJECTED => 'Rechazada',
            ],
        ]);
    }

    public function review(Request $request, Appeal $appeal, ChangeAccountStatus $accounts): RedirectResponse
    {
        $input = $request->validate([
            'decision' => ['required', Rule::in([Appeal::STATUS_ACCEPTED, Appeal::STATUS_REJECTED])],
            'resolution' => ['required', 'string', 'max:2000'],
        ]);
        abort_if($appeal->status !== Appeal::STATUS_PENDING, 422, 'Esta apelación ya fue revisada.');

        DB::transaction(function () use ($appeal, $input, $request, $accounts): void {
            $user = $appeal->user;
            if ($input['decision'] === Appeal::STATUS_ACCEPTED && $user) {
                $action = $user->disabled_at !== null ? 'enable' : ($user->suspended_until?->isFuture() ? 'lift' : null);
                if ($action) {
                    $accounts->apply($request->user(), $user, $action, $input['resolution'], [
                        'role' => '',
                        'hours' => 0,
                        'permissions' => [],
                    ]);
                }
            }

            $appeal->update([
                'status' => $input['decision'],
                'reviewer_id' => $request->user()->id,
                'resolution' => $input['resolution'],
                'reviewed_at' => now(),
            ]);
        });

        return redirect()->route('admin.appeals.show', $appeal)->with('status', 'La apelación fue gestionada.');
    }
}
