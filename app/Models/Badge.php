<?php

namespace App\Models;

use Database\Factories\BadgeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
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
 */
#[Fillable(['name', 'slug', 'description', 'color', 'icon_svg', 'icon_path', 'is_active', 'rule_type', 'rule_value', 'rule_values', 'sort_order'])]
class Badge extends Model
{
    public const RULE_TYPES = [
        'manual' => 'Asignación manual',
        'role' => 'Por rol',
        'posts_count' => 'Por cantidad de publicaciones (próximamente)',
        'account_age' => 'Por antigüedad de cuenta (próximamente)',
        'first_account' => 'Primera cuenta registrada (próximamente)',
        'event' => 'Por evento (próximamente)',
    ];

    public const AUTOMATED_RULE_TYPES = ['role'];

    /** @use HasFactory<BadgeFactory> */
    use HasFactory;

    public function iconUrl(): string
    {
        return route('badges.icon', ['badge' => $this, 'v' => hash('xxh128', (string) $this->icon_path)]);
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'rule_values' => 'array'];
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['awarded_by', 'awarded_at', 'source'])
            ->withTimestamps();
    }
}
