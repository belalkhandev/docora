<?php

namespace App\Modules\Doctors\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Actions\RefreshCatalogCountsAction;
use App\Modules\Catalog\Models\Specialty;
use App\Modules\Doctors\Actions\SyncDoctorIndexAction;
use App\Modules\Doctors\Data\DoctorProfileData;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Media\Services\MediaService;
use App\Support\RichText;
use App\Support\WebpImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class DoctorProfileService
{
    private const int PHOTO_PIXELS = 800;

    public function __construct(
        private SyncDoctorIndexAction $index,
        private RefreshCatalogCountsAction $counts,
        private MediaService $media,
    ) {}

    public function forUser(User $user): Doctor
    {
        $doctor = Doctor::query()->where('user_id', $user->id)->with(['specialties', 'translations'])->first();

        abort_if($doctor === null, 403);

        return $doctor;
    }

    public function show(Doctor $doctor): DoctorProfileData
    {
        return DoctorProfileData::fromModel($doctor);
    }

    public function update(Doctor $doctor, DoctorProfileData $data): DoctorProfileData
    {
        DB::transaction(function () use ($doctor, $data): void {
            $doctor->update([
                'title' => $data->title,
                'first_name' => $data->first_name,
                'last_name' => $data->last_name,
                'degrees' => $data->degrees,
                'headline' => $data->headline,
                'bio' => RichText::html($data->bio),
                'email' => $data->email,
                'phone' => $data->phone,
                'registration_number' => $data->registration_number,
                'years_of_experience' => $data->years_of_experience,
                'languages' => array_values($data->languages),
                'services' => array_values($data->services),
                'education' => array_values($data->education),
                'experience' => array_values($data->experience),
                'social' => array_map(fn (?string $value): string => $value ?? '', $data->social),
                ...($data->faqs !== null ? ['faqs' => $this->cleanFaqs($data->faqs)] : []),
            ]);

            $doctor->syncSpecialties(Specialty::idsFor($data->specialties));

            $this->syncTranslation($doctor, $data->bn);
        });

        $this->index->handle($doctor);
        $this->counts->handle();

        return DoctorProfileData::fromModel($doctor->refresh()->load(['specialties', 'translations']));
    }

    public function updatePhoto(Doctor $doctor, UploadedFile $photo): string
    {
        try {
            $media = $this->media->upload($photo, $doctor, 'photo', 'doctors', self::PHOTO_PIXELS);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(['photo' => $exception->getMessage()]);
        }

        $previous = $doctor->profile_photo_url;
        $doctor->update(['profile_photo_url' => $media->url()]);

        if ($previous && str_contains($previous, '/storage/doctors/')) {
            WebpImage::delete('doctors/'.basename($previous));
        }

        foreach ($doctor->photos()->whereKeyNot($media->id)->get() as $old) {
            $this->media->delete($old);
        }

        return $doctor->profile_photo_url;
    }

    /** @return list<array{question: string, answer: string}> */
    private function cleanFaqs(array $faqs): array
    {
        return array_values(array_map(fn (array $faq): array => [
            'question' => trim($faq['question']),
            'answer' => trim($faq['answer']),
        ], $faqs));
    }

    private function syncTranslation(Doctor $doctor, ?array $bn): void
    {
        $filled = $bn !== null && ($bn['full_name'] ?? '') !== '';

        if (! $filled) {
            $doctor->translations()->where('locale', 'bn')->delete();

            return;
        }

        $doctor->translations()->updateOrCreate(['locale' => 'bn'], [
            'full_name' => $bn['full_name'],
            'headline' => $bn['headline'] ?? null,
            'bio' => RichText::html($bn['bio'] ?? null),
            'services' => array_values($bn['services'] ?? []),
            ...(array_key_exists('faqs', $bn) ? ['faqs' => $this->cleanFaqs($bn['faqs'] ?? [])] : []),
        ]);
    }
}
