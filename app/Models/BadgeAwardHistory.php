<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['family_id', 'badge_id', 'user_id', 'action', 'source', 'occurred_at', 'ended_at', 'metadata'])]
class BadgeAwardHistory extends Model
{
    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'ended_at' => 'datetime',
            'metadata' => 'array',
        ];
    }
}
