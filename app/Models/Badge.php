<?php

namespace App\Models;

use Database\Factories\BadgeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string $description
 * @property string $color
 * @property string $icon_svg
 * @property string|null $icon_path
 * @property bool $is_active
 * @property bool $is_permanent
 * @property int|null $family_id
 */
#[Fillable(['name', 'slug', 'description', 'color', 'icon_svg', 'icon_path', 'is_active', 'is_permanent', 'family_id', 'rule_type', 'rule_value', 'rule_values', 'sort_order'])]
class Badge extends Model
{
    /** @use HasFactory<BadgeFactory> */
    use HasFactory;

    public function iconUrl(): string
    {
        return route('badges.icon', ['badge' => $this, 'v' => hash('xxh128', (string) $this->icon_path)]);
    }

    /** @return BelongsTo<BadgeFamily, $this> */
    public function family(): BelongsTo
    {
        return $this->belongsTo(BadgeFamily::class, 'family_id');
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_permanent' => 'boolean', 'rule_values' => 'array'];
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['awarded_by', 'awarded_at', 'source'])
            ->withTimestamps();
    }
}
