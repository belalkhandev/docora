<?php

namespace App\Modules\Media\Services;

use App\Modules\Media\Models\Media;
use App\Support\WebpImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Throwable;

final class MediaService
{
    private const int MAX_SOURCE_PIXELS = 30_000_000;

    public function upload(UploadedFile $file, Model $owner, string $collection, string $directory, int $max = 1600): Media
    {
        $this->guardSize($file);

        $path = WebpImage::store($file, $directory, $max);

        try {
            return Media::query()->create([
                'mediable_type' => $owner->getMorphClass(),
                'mediable_id' => $owner->getKey(),
                'collection' => $collection,
                'path' => $path,
            ]);
        } catch (Throwable $exception) {
            WebpImage::delete($path);

            throw $exception;
        }
    }

    public function delete(Media $media): void
    {
        $media->delete();
        WebpImage::delete($media->path);
    }

    private function guardSize(UploadedFile $file): void
    {
        [$width, $height] = @getimagesize($file->getRealPath()) ?: [0, 0];

        if ($width * $height > self::MAX_SOURCE_PIXELS) {
            throw ValidationException::withMessages(['image' => 'This picture is too large. Please use a smaller one.']);
        }
    }
}
