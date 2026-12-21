<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Services;

use App\Modules\Doctors\Models\Doctor;
use App\Support\WebpImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Keeps the signature on the private disk, so no public address ever serves it.
 */
final class DoctorSignature
{
    private const int MAX_PIXELS = 700;

    public function store(Doctor $doctor, UploadedFile $file): void
    {
        $previous = $doctor->signature_path;

        $doctor->update(['signature_path' => WebpImage::store($file, 'signatures', self::MAX_PIXELS, 'local')]);
        $this->remove($previous);
    }

    public function delete(Doctor $doctor): void
    {
        $previous = $doctor->signature_path;

        $doctor->update(['signature_path' => null]);
        $this->remove($previous);
    }

    public function dataUri(Doctor $doctor): ?string
    {
        $bytes = $doctor->signature_path === null ? null : Storage::disk('local')->get($doctor->signature_path);

        return $bytes === null ? null : 'data:image/webp;base64,'.base64_encode($bytes);
    }

    private function remove(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('local')->delete($path);
        }
    }
}
