<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function moderate(User $actor): bool
    {
        return $actor->canModerate();
    }

    public function administer(User $actor): bool
    {
        return $actor->isActive() && $actor->isAdministrator();
    }

    public function suspend(User $actor, User $target): bool
    {
        return $actor->canModerate() && ! $actor->is($target)
            && ($actor->isAdministrator() || $target->role === User::ROLE_USER);
    }
}
