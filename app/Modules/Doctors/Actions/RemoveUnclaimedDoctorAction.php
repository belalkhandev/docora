<?php

namespace App\Modules\Doctors\Actions;

use App\Modules\Doctors\Models\Doctor;
use App\Modules\Media\Services\MediaService;
use Illuminate\Support\Facades\DB;
use LogicException;

final readonly class RemoveUnclaimedDoctorAction
{
    public function __construct(private MediaService $media) {}

    public function handle(Doctor $doctor): void
    {
        if (! $doctor->isUnclaimed()) {
            throw new LogicException('Only an imported profile that nobody claimed can be removed.');
        }

        $photos = $doctor->photos()->get();
        $doctor->delete();

        DB::afterCommit(function () use ($photos): void {
            foreach ($photos as $photo) {
                $this->media->delete($photo);
            }
        });
    }
}
