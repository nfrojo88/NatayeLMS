<?php

namespace App\Domains\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Saves an uploaded picture (student photo, school logo) on the private
 * disk. The picture is decoded and saved again, scaled down, which also
 * removes hidden data such as the GPS location a phone camera records.
 */
class StoreImage
{
    public const DISK = 'local';

    public const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public const MAX_KILOBYTES = 5 * 1024;

    /**
     * @return string the stored path
     */
    public function handle(UploadedFile $file, string $directory, int $maxSide = 800): string
    {
        $info = @getimagesize($file->getRealPath());

        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw ValidationException::withMessages(['photo' => __('Upload a JPG, PNG or WebP picture.')]);
        }

        [$width, $height] = $info;

        if ($width < 1 || $height < 1 || $width * $height > 40_000_000) {
            throw ValidationException::withMessages(['photo' => __('This picture is too large. Use one under 40 megapixels.')]);
        }

        $source = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file->getRealPath()),
            IMAGETYPE_PNG => @imagecreatefrompng($file->getRealPath()),
            IMAGETYPE_WEBP => @imagecreatefromwebp($file->getRealPath()),
        };

        if ($source === false) {
            throw ValidationException::withMessages(['photo' => __('This picture could not be read.')]);
        }

        $scale = min(1, $maxSide / max($width, $height));
        $target = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        $keepsTransparency = $info[2] !== IMAGETYPE_JPEG;

        if ($keepsTransparency) {
            imagealphablending($target, false);
            imagesavealpha($target, true);
        }

        imagecopyresampled($target, $source, 0, 0, 0, 0, imagesx($target), imagesy($target), $width, $height);

        ob_start();
        $keepsTransparency ? imagepng($target, null, 8) : imagejpeg($target, null, 85);
        $bytes = (string) ob_get_clean();
        imagedestroy($source);
        imagedestroy($target);

        $path = trim($directory, '/').'/'.Str::uuid().($keepsTransparency ? '.png' : '.jpg');
        Storage::disk(self::DISK)->put($path, $bytes);

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path !== null) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    /**
     * The stored picture as an HTTP response, for authorised viewers only.
     */
    public static function response(string $path): BinaryFileResponse
    {
        $disk = Storage::disk(self::DISK);
        abort_unless($disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Content-Type' => str_ends_with($path, '.png') ? 'image/png' : 'image/jpeg',
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
