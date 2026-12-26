<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ChangeAccountStatus
{
    public function __construct(
        private ProtectAdministrators $protection,
        private ModerationLog $log,
        private ForumNotifications $notifications,
        private SyncRoleBadges $syncRoleBadges,
    ) {}

    /**
     * @param  array{role: string, hours: int, permissions: list<string>}  $options
     */
    public function apply(User $actor, User $target, string $action, string $reason, array $options): void
    {
        $this->protection->apply($target, function (User $locked) use ($actor, $action, $reason, $options): void {
            if (in_array($action, ['suspend', 'lift'], true)) {
                Gate::forUser($actor)->authorize('suspend', $locked);
            } else {
                Gate::forUser($actor)->authorize('administer', User::class);
            }

            $changes = match ($action) {
                'suspend' => ['suspended_until' => now()->addHours($options['hours'])],
                'lift' => ['suspended_until' => null],
                'disable' => ['disabled_at' => now(), 'remember_token' => Str::random(60)],
                'enable' => ['disabled_at' => null],
                'role' => ['role' => $options['role']],
                'permissions' => ['denied_permissions' => $options['permissions'] ?: null],
                default => abort(422),
            };
            $locked->forceFill($changes)->save();
            if ($action === 'role') {
                $locked->syncRoles([$options['role']]);
            }
            $this->syncRoleBadges->forUser($locked->fresh());

            if ($action === 'disable') {
                DB::table('sessions')->where('user_id', $locked->id)->delete();
                DB::table('password_reset_tokens')->where('email', $locked->email)->delete();
            }

            $notification = match ($action) {
                'suspend' => 'suspension',
                'disable' => 'disabled',
                'lift', 'enable' => 'restoration',
                default => null,
            };
            if ($notification) {
                $this->notifications->send($locked, $actor, $notification, reason: $reason);
            }
            $this->log->record($actor, 'user', $locked->id, $action === 'role' ? 'role:'.$options['role'] : $action, $reason);
        });
    }
}
