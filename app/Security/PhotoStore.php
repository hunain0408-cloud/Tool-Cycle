<?php

namespace App\Security;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// Saves an uploaded photo as a new, smaller WebP file.
// Creating a new file removes hidden data, such as the GPS location that phones add to photos.
class PhotoStore
{
    private const MAX_SIDE = 1600;

    private const MAX_PIXELS = 50_000_000;

    private const QUALITY = 82;

    public static function save(UploadedFile $file, string $folder): string
    {
        $bytes = (string) file_get_contents($file->getRealPath());
        $hasExif = str_contains(substr($bytes, 0, 65536), "Exif\0\0");

        // Without these PHP extensions the photo could not be converted, or could end up sideways.
        if (! function_exists('imagewebp') || ($hasExif && ! function_exists('exif_read_data'))) {
            return $file->store($folder, 'public');
        }

        [$width, $height] = getimagesizefromstring($bytes) ?: [0, 0];
        if ($width < 1 || $height < 1 || $width * $height > self::MAX_PIXELS) {
            self::fail('This photo is too large or could not be read. Please choose another photo.');
        }

        // A large phone photo needs more memory while it is open.
        $memory = ini_parse_quantity((string) ini_get('memory_limit'));
        if ($memory > 0 && $memory < 512 * 1024 * 1024) {
            ini_set('memory_limit', '512M');
        }
        $image = @imagecreatefromstring($bytes);
        if (! $image) {
            self::fail('This photo could not be read. Please choose another photo.');
        }
        imagepalettetotruecolor($image);

        $scale = min(1, self::MAX_SIDE / max($width, $height));
        if ($scale < 1) {
            $image = imagescale($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        }

        // Phones often save a photo sideways and note the correct direction in the hidden data.
        $direction = $hasExif ? (@exif_read_data($file->getRealPath())['Orientation'] ?? 1) : 1;
        $degrees = [3 => 180, 6 => -90, 8 => 90][$direction] ?? 0;
        if ($degrees !== 0) {
            $image = imagerotate($image, $degrees, 0);
        }

        imagealphablending($image, false);
        imagesavealpha($image, true);
        ob_start();
        imagewebp($image, null, self::QUALITY);
        $path = $folder.'/'.Str::random(40).'.webp';
        Storage::disk('public')->put($path, (string) ob_get_clean());

        return $path;
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['images' => $message]);
    }
}
