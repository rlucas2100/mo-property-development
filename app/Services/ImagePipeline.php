<?php

namespace App\Services;

use App\Models\Photo;
use GdImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Turns an uploaded photo into web-ready copies: turned the right way up, resized
 * to a few widths and saved as WebP (or JPEG where the server can't make WebP).
 * Because the picture is redrawn, hidden details such as the GPS location where it
 * was taken are left behind. The main colour is kept to show while it loads.
 */
class ImagePipeline
{
    public const WIDTHS = [480, 960, 1600];

    public const DISK = 'local';

    public const FOLDER = 'media/photos';

    /** Bigger than this would use too much memory on shared hosting. */
    public const MAX_PIXELS = 30_000_000;

    /** A stored copy's name: the photo's id, its width and the format, e.g. 01jf…-960.webp */
    public const FILE_PATTERN = '/^[a-z0-9]{26}-\d{2,4}\.(?:webp|jpg)$/';

    /** @param array<string, mixed> $attributes alt text, caption and so on */
    public function store(UploadedFile|string $file, Model $owner, array $attributes = []): Photo
    {
        $path = $file instanceof UploadedFile ? (string) $file->getRealPath() : $file;
        $info = @getimagesize($path);

        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) {
            throw new RuntimeException('Please choose a JPEG, PNG or WebP photo.');
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw new RuntimeException('That photo is too big to process. Please use one under 30 megapixels.');
        }

        @ini_set('memory_limit', '512M');
        $image = $this->orient($this->load($path, $info[2]), $path, $info[2]);
        $width = imagesx($image);
        $height = imagesy($image);
        $format = function_exists('imagewebp') ? 'webp' : 'jpg';
        $name = Str::lower((string) Str::ulid());

        $sizes = [];
        foreach (self::WIDTHS as $target) {
            if ($target > $width && $sizes !== []) {
                break;   // never enlarge
            }
            $w = min($target, $width);
            $h = max(1, (int) round($height * $w / $width));
            $copy = $w === $width ? $image : imagescale($image, $w, $h, IMG_BICUBIC);
            if (! $copy instanceof GdImage) {
                throw new RuntimeException('The photo could not be resized.');
            }
            Storage::disk(self::DISK)->put(self::FOLDER."/{$name}-{$w}.{$format}", $this->encode($copy, $format));
            $sizes[] = $w;
        }

        $nextOrder = (int) Photo::query()->where('photoable_type', $owner->getMorphClass())->where('photoable_id', $owner->getKey())->max('sort_order') + 1;

        return Photo::create($attributes + [
            'photoable_type' => $owner->getMorphClass(),
            'photoable_id' => $owner->getKey(),
            'file' => $name,
            'width' => $width,
            'height' => $height,
            'sizes' => $sizes,
            'format' => $format,
            'colour' => $this->colour($image),
            'sort_order' => $nextOrder,
        ]);
    }

    /** Remove a photo and every stored copy of it. */
    public function delete(Photo $photo): void
    {
        foreach ($photo->sizes ?? [] as $w) {
            Storage::disk(self::DISK)->delete(self::FOLDER."/{$photo->file}-{$w}.{$photo->format}");
        }
        $photo->delete();
    }

    public static function path(string $file): string
    {
        return self::FOLDER.'/'.$file;
    }

    private function load(string $path, int $type): GdImage
    {
        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            IMAGETYPE_GIF => @imagecreatefromgif($path),
            default => false,
        };

        if (! $image instanceof GdImage) {
            throw new RuntimeException('That photo could not be opened. It may be damaged.');
        }
        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }
        imagealphablending($image, true);
        imagesavealpha($image, true);

        return $image;
    }

    /** Phones store photos sideways with a note saying which way is up; turn them properly. */
    private function orient(GdImage $image, string $path, int $type): GdImage
    {
        if ($type !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);

        if (in_array($orientation, [2, 4], true)) {
            imageflip($image, $orientation === 2 ? IMG_FLIP_HORIZONTAL : IMG_FLIP_VERTICAL);
        }
        $angle = match ($orientation) {
            3 => 180,
            6, 5 => -90,
            8, 7 => 90,
            default => 0,
        };
        if ($angle !== 0) {
            $rotated = imagerotate($image, $angle, 0);
            $image = $rotated instanceof GdImage ? $rotated : $image;
        }
        if (in_array($orientation, [5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        return $image;
    }

    private function encode(GdImage $image, string $format): string
    {
        ob_start();
        if ($format === 'webp') {
            imagewebp($image, null, 80);
        } else {
            // JPEG has no transparency: put the picture on white first.
            $flat = imagecreatetruecolor(imagesx($image), imagesy($image));
            imagefill($flat, 0, 0, (int) imagecolorallocate($flat, 255, 255, 255));
            imagecopy($flat, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
            imageinterlace($flat, true);
            imagejpeg($flat, null, 82);
        }

        return (string) ob_get_clean();
    }

    private function colour(GdImage $image): string
    {
        $dot = imagescale($image, 1, 1, IMG_BICUBIC);
        if (! $dot instanceof GdImage) {
            return '#2a1a3e';
        }
        $rgb = imagecolorat($dot, 0, 0);

        return sprintf('#%02x%02x%02x', ($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF);
    }
}
