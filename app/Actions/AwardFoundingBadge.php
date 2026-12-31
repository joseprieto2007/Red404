<?php

namespace App\Actions;

use App\Models\User;

class AwardFoundingBadge
{
    public function __construct(private EvaluateBadgeConditions $evaluator) {}

    public function forUser(User $user): void
    {
        $this->evaluator->forUser($user, ['account_number']);
    }
}
