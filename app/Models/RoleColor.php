<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable(['role', 'color'])]
class RoleColor extends Model
{
    /** @return array<string, string> */
    public static function palette(): array
    {
        return Cache::rememberForever('role-colors.palette', fn (): array => self::query()->pluck('color', 'role')->all());
    }

    public static function clearPaletteCache(): void
    {
        Cache::forget('role-colors.palette');
    }
}
