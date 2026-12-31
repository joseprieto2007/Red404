<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property CarbonInterface|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property string $username
 * @property string $role
 * @property-read Collection<int, Role> $roles
 * @property string|null $bio
 * @property string|null $github_url
 * @property string|null $website_url
 * @property string|null $avatar_path
 * @property CarbonInterface|null $disabled_at
 * @property CarbonInterface|null $suspended_until
 * @property list<string>|null $denied_permissions
 */
#[Fillable(['name', 'username', 'email', 'password', 'bio', 'github_url', 'website_url'])]
#[Hidden(['email', 'email_verified_at', 'password', 'remember_token', 'denied_permissions'])]
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    public const CARD_COLUMNS = ['id', 'name', 'username', 'role', 'avatar_path'];

    public const SYSTEM_USERNAME = 'red404';

    public const ROLE_USER = 'user';

    public const ROLE_MODERATOR = 'moderator';

    public const ROLE_ADMINISTRATOR = 'administrator';

    public const ROLE_LABELS = [
        self::ROLE_USER => 'Usuario',
        self::ROLE_MODERATOR => 'Moderador',
        self::ROLE_ADMINISTRATOR => 'Administrador',
    ];

    public const PARTICIPATION_PERMISSIONS = [
        'publish' => 'Crear y gestionar publicaciones propias',
        'answer' => 'Crear y gestionar respuestas propias',
        'comment' => 'Crear y gestionar comentarios propios',
        'solution' => 'Marcar respuestas en publicaciones propias',
        'like' => 'Dar o quitar Me gusta',
        'bookmark' => 'Guardar o quitar publicaciones',
        'report' => 'Enviar reportes',
    ];

    protected $attributes = ['role' => self::ROLE_USER];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'disabled_at' => 'datetime',
            'suspended_until' => 'datetime',
            'denied_permissions' => 'array',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }

    public function preferredLocale(): string
    {
        return 'es';
    }

    public function isEnabled(): bool
    {
        return $this->disabled_at === null && ! $this->suspended_until?->isFuture();
    }

    public function isActive(): bool
    {
        return $this->hasVerifiedEmail() && $this->isEnabled();
    }

    public function isAdministrator(): bool
    {
        return $this->role === self::ROLE_ADMINISTRATOR
            || $this->hasRole(self::ROLE_ADMINISTRATOR)
            || $this->hasPermissionTo('administer');
    }

    public function mayParticipate(string $permission): bool
    {
        $canParticipateWithoutVerification = in_array($permission, ['like', 'bookmark'], true);
        $isEligible = $canParticipateWithoutVerification
            ? $this->disabled_at === null && ! $this->suspended_until?->isFuture()
            : $this->isActive();

        return $isEligible && isset(self::PARTICIPATION_PERMISSIONS[$permission])
            && ! in_array($permission, $this->denied_permissions ?? [], true)
            && ($this->role === self::ROLE_USER || $this->hasPermissionTo($permission));
    }

    public function canModerate(): bool
    {
        return $this->isActive()
            && (in_array($this->role, [self::ROLE_ADMINISTRATOR, self::ROLE_MODERATOR], true)
                || $this->hasPermissionTo('moderate-content'));
    }

    public function avatarUrl(bool $small = false): string
    {
        return route('users.avatar', [
            'user' => $this->username,
            'v' => hash('xxh128', (string) $this->avatar_path),
            'size' => $small && str_ends_with((string) $this->avatar_path, '.png') ? 'small' : null,
        ]);
    }

    public function roleLabel(): string
    {
        return $this->roleModel()?->displayLabel() ?? self::ROLE_LABELS[$this->role] ?? str($this->role)->headline()->toString();
    }

    public function roleModel(): ?Role
    {
        return $this->roles->firstWhere('name', $this->role);
    }

    public static function compactCount(int $count): string
    {
        foreach ([1_000_000_000 => 'B', 1_000_000 => 'M', 1_000 => 'K'] as $threshold => $suffix) {
            if ($count >= $threshold) {
                $value = $count / $threshold;

                return rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.').$suffix;
            }
        }

        return (string) $count;
    }

    /** @return BelongsToMany<User, $this> */
    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'user_follows', 'followed_id', 'follower_id')
            ->withPivot('notifications_enabled');
    }

    /** @return BelongsToMany<User, $this> */
    public function following(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'user_follows', 'follower_id', 'followed_id')
            ->withPivot('notifications_enabled');
    }

    /** @return BelongsToMany<Badge, $this> */
    public function badges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class)
            ->withPivot(['family_id', 'awarded_by', 'awarded_at', 'source'])
            ->withTimestamps();
    }
}
