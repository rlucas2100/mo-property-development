<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\ImagePipeline;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Photos are kept outside the public folder and sent from here. Each file name
 * is random and never reused, so browsers may keep a copy for a year.
 */
class MediaController extends Controller
{
    public function photo(string $file): BinaryFileResponse
    {
        abort_unless(preg_match(ImagePipeline::FILE_PATTERN, $file) === 1, 404);

        $disk = Storage::disk(ImagePipeline::DISK);
        $path = ImagePipeline::FOLDER.'/'.$file;
        abort_unless($disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Content-Type' => str_ends_with($file, '.webp') ? 'image/webp' : 'image/jpeg',
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
