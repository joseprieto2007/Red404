<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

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
 * @property string|null $bio
 * @property string|null $github_url
 * @property string|null $website_url
 * @property string|null $avatar_path
 * @property CarbonInterface|null $disabled_at
 * @property CarbonInterface|null $suspended_until
 */
#[Fillable(['name', 'username', 'email', 'password', 'bio', 'github_url', 'website_url'])]
#[Hidden(['email', 'email_verified_at', 'password', 'remember_token'])]
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_USER = 'user';

    public const ROLE_MODERATOR = 'moderator';

    public const ROLE_ADMINISTRATOR = 'administrator';

    public const ROLE_LABELS = [
        self::ROLE_USER => 'Usuario',
        self::ROLE_MODERATOR => 'Moderador',
        self::ROLE_ADMINISTRATOR => 'Administrador',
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

    public function isActive(): bool
    {
        return $this->hasVerifiedEmail() && $this->disabled_at === null && ! $this->suspended_until?->isFuture();
    }

    public function isAdministrator(): bool
    {
        return $this->role === self::ROLE_ADMINISTRATOR;
    }

    public function canModerate(): bool
    {
        return $this->isActive() && in_array($this->role, [self::ROLE_ADMINISTRATOR, self::ROLE_MODERATOR], true);
    }

    public function roleLabel(): string
    {
        return self::ROLE_LABELS[$this->role];
    }
}
