<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Creates one small placeholder image per call and stores it on the public disk
 * (storage/app/public/seed). Uses PHP GD when available, otherwise writes a
 * tiny valid 1x1 PNG so seeding never fails on machines without GD.
 */
final class PlaceholderImageGenerator
{
    /** @var list<array{int, int, int}> */
    private const PALETTE = [
        [231, 111, 81],
        [244, 162, 97],
        [233, 196, 106],
        [42, 157, 143],
        [38, 70, 83],
        [142, 202, 230],
        [179, 136, 235],
        [120, 170, 90],
    ];

    private const FALLBACK_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    /** Returns the path relative to the public disk, e.g. "seed/3f2a....jpg". */
    public static function make(string $label, int $colorIndex = 0): string
    {
        $disk = Storage::disk('public');
        $jpeg = self::renderJpeg($label, $colorIndex);

        if ($jpeg !== null) {
            $path = 'seed/' . Str::uuid()->toString() . '.jpg';
            $disk->put($path, $jpeg);

            return $path;
        }

        $path = 'seed/' . Str::uuid()->toString() . '.png';
        $disk->put($path, (string) base64_decode(self::FALLBACK_PNG, true));

        return $path;
    }

    private static function renderJpeg(string $label, int $colorIndex): ?string
    {
        if (!function_exists('imagecreatetruecolor') || !function_exists('imagejpeg')) {
            return null;
        }

        $width = 640;
        $height = 420;
        $image = imagecreatetruecolor($width, $height);

        if ($image === false) {
            return null;
        }

        [$r, $g, $b] = self::PALETTE[$colorIndex % count(self::PALETTE)];
        $background = imagecolorallocate($image, $r, $g, $b);
        $white = imagecolorallocate($image, 255, 255, 255);
        $dark = imagecolorallocate($image, 38, 38, 38);

        imagefilledrectangle($image, 0, 0, $width, $height, $background);
        imagefilledellipse($image, intdiv($width, 2), 170, 240, 240, $white);   // the "plate"
        imagefilledrectangle($image, 0, $height - 70, $width, $height, $white); // caption band

        $caption = Str::limit($label, 45, '');
        $font = 5;
        $textWidth = imagefontwidth($font) * strlen($caption);
        imagestring($image, $font, max(0, intdiv($width - $textWidth, 2)), $height - 50, $caption, $dark);

        ob_start();
        imagejpeg($image, null, 80);

        return (string) ob_get_clean();
    }
}