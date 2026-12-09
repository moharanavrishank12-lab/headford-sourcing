<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Re-saves every uploaded photo as a fresh file: removes EXIF/GPS location, camera data
 * and anything hidden inside the file, and caps the size. PNGs with transparency stay PNG
 * (for logos); everything else becomes JPEG.
 */
class ImageSanitizer
{
    public static ?array $last = null; // width, height, size of the last saved file

    public static function store(UploadedFile $file, string $folder, int $max = 1600, bool $allowPng = false): ?string
    {
        // Refuse "image bombs": small files that unpack into a huge picture and use up the server's memory.
        $size = @getimagesize($file->getRealPath());
        if (! $size || $size[0] < 1 || $size[1] < 1 || $size[0] * $size[1] > 40_000_000) {
            return null;
        }
        $raw = @file_get_contents($file->getRealPath());
        $img = $raw !== false ? @imagecreatefromstring($raw) : false;
        if (! $img) {
            return null;
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min(1, $max / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $png = $allowPng && str_starts_with($raw, "\x89PNG");

        $out = imagecreatetruecolor($nw, $nh);
        if ($png) {
            imagealphablending($out, false);
            imagesavealpha($out, true);
            imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
        } else {
            imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        }
        imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);

        $dir = public_path('uploads/' . $folder);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = Str::random(40) . ($png ? '.png' : '.jpg');
        $png ? imagepng($out, $dir . '/' . $name, 7) : imagejpeg($out, $dir . '/' . $name, 85);
        imagedestroy($img);
        imagedestroy($out);
        self::$last = ['width' => $nw, 'height' => $nh, 'size' => filesize($dir . '/' . $name)];

        return $folder . '/' . $name;
    }
}
