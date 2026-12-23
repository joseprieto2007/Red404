<?php

namespace App\Actions;

use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProtectAdministrators
{
    /** @param Closure(User): void $change */
    public function apply(User $target, Closure $change): void
    {
        DB::transaction(function () use ($target, $change): void {
            $administrators = User::where('role', User::ROLE_ADMINISTRATOR)->orderBy('id')->lockForUpdate()->get();
            $locked = User::lockForUpdate()->findOrFail($target->id);
            $wasActive = $locked->isAdministrator() && $locked->isActive();

            $change($locked);

            if ($wasActive) {
                $updated = $locked->fresh();
                if ((! $updated?->isAdministrator() || ! $updated->isActive())
                    && ! $administrators->contains(fn (User $user): bool => ! $user->is($locked) && $user->isActive())) {
                    throw ValidationException::withMessages(['account' => 'Debe quedar al menos un administrador activo.']);
                }
            }
        }, 3);
    }
}
