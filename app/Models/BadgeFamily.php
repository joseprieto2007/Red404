<?php

namespace App\Models;

use Database\Factories\BadgeFamilyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string $description
 * @property string $rule_type
 * @property bool $is_active
 * @property bool $is_permanent
 * @property bool $notifications_enabled
 */
#[Fillable(['name', 'slug', 'description', 'rule_type', 'is_active', 'is_permanent', 'notifications_enabled'])]
class BadgeFamily extends Model
{
    /** @use HasFactory<BadgeFamilyFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_permanent' => 'boolean',
            'notifications_enabled' => 'boolean',
        ];
    }

    /** @return HasMany<Badge, $this> */
    public function badges(): HasMany
    {
        return $this->hasMany(Badge::class, 'family_id')->orderBy('rule_value')->orderBy('id');
    }
}
