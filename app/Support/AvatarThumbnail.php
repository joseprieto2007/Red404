<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class AvatarThumbnail
{
    private const SIZE = 96;

    public static function path(string $original): string
    {
        return $original.'.thumb.png';
    }

    public function resolve(string $original): string
    {
        $disk = Storage::disk('local');
        $thumbnail = self::path($original);
        if ($disk->exists($thumbnail)) {
            return $thumbnail;
        }
        if (! extension_loaded('gd') || $disk->size($original) < 32768) {
            return $original;
        }

        $bytes = $disk->get($original);
        if (! $bytes || str_contains($bytes, 'acTL') || str_contains($bytes, 'eXIf')) {
            return $original;
        }
        [$width, $height, $type] = getimagesizefromstring($bytes) ?: [0, 0, null];
        if ($type !== IMAGETYPE_PNG || min($width, $height) <= self::SIZE || max($width, $height) > 2000) {
            return $original;
        }

        $source = imagecreatefromstring($bytes);
        if (! $source) {
            return $original;
        }
        $image = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        $side = min($width, $height);
        imagecopyresampled($image, $source, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), self::SIZE, self::SIZE, $side, $side);

        $temporary = $disk->path($thumbnail).'.'.bin2hex(random_bytes(8));
        try {
            if (imagepng($image, $temporary) && $disk->exists($original)) {
                $destination = $disk->path($thumbnail);
                if (is_file($destination) || rename($temporary, $destination)) {
                    return $thumbnail;
                }
            }
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }

        return $original;
    }
}
