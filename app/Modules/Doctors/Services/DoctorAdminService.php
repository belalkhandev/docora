<?php

namespace App\Modules\Doctors\Services;

use App\Modules\Billing\Services\DoctorAccess;
use App\Modules\Billing\Services\FreeTrialService;
use App\Modules\Catalog\Actions\RefreshCatalogCountsAction;
use App\Modules\Catalog\Models\Specialty;
use App\Modules\Doctors\Actions\SyncDoctorIndexAction;
use App\Modules\Doctors\Data\AdminDoctorData;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Enums\DoctorType;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Seo\Services\SitemapCache;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class DoctorAdminService
{
    public function __construct(
        private SyncDoctorIndexAction $index,
        private RefreshCatalogCountsAction $counts,
        private SitemapCache $sitemap,
        private DoctorAccess $access,
        private FreeTrialService $trials,
    ) {}

    public function paginate(?string $search, ?string $status, int $page, int $perPage = 20, ?string $specialty = null): LengthAwarePaginator
    {
        return Doctor::query()
            ->with(['specialties:id,name', 'chambers:id,doctor_id,area_id', 'chambers.area:id,name,city_id', 'chambers.area.city:id,name'])
            ->when($status, fn (Builder $query, string $value) => $value === 'unclaimed' ? $query->unclaimed() : $query->where('status', $value))
            ->when($specialty, fn (Builder $query, string $value) => $query->whereHas('specialties', fn (Builder $inner) => $inner->where('name', $value)))
            ->when($search, fn (Builder $query, string $term) => $query->where(fn (Builder $inner) => $inner
                ->where('first_name', 'like', "{$term}%")
                ->orWhere('last_name', 'like', "{$term}%")
                ->orWhere('email', 'like', "{$term}%")
                ->orWhere('registration_number', 'like', "{$term}%")
                ->orWhere('phone', 'like', "{$term}%")
                ->orWhereHas('specialties', fn (Builder $specialtyQuery) => $specialtyQuery->where('name', 'like', "{$term}%"))))
            ->orderByRaw("status = 'pending' DESC")
            ->orderByDesc('id')
            ->paginate($perPage, ['id', 'slug', 'title', 'first_name', 'last_name', 'email', 'phone', 'registration_number', 'type', 'status', 'is_listed', 'rating', 'reviews_count', 'profile_photo_url', 'imported_at', 'claimed_at', 'created_at'], 'page', $page);
    }

    public function stats(): array
    {
        $counts = Doctor::query()->groupBy('status')->selectRaw('status, COUNT(*) AS total')->pluck('total', 'status');

        return collect(DoctorStatus::cases())
            ->mapWithKeys(fn (DoctorStatus $status): array => [$status->value => (int) ($counts[$status->value] ?? 0)])
            ->all();
    }

    public function update(Doctor $doctor, AdminDoctorData $data): Doctor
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
                'type' => DoctorType::from($data->type),
                'years_of_experience' => $data->years_of_experience,
            ]);

            $doctor->syncSpecialties(Specialty::idsFor($data->specialties));
        });

        return $this->setStatus($doctor, DoctorStatus::from($data->status));
    }

    public function setType(Doctor $doctor, DoctorType $type): Doctor
    {
        $doctor->update(['type' => $type]);

        return $doctor;
    }

    public function setStatus(Doctor $doctor, DoctorStatus $status): Doctor
    {
        if ($status === DoctorStatus::Published && $doctor->imported_at === null && ! $this->access->profileCovered($doctor)) {
            throw ValidationException::withMessages(['status' => 'The profile fee has not been paid yet, so this doctor cannot be published.']);
        }

        $doctor->update([
            'status' => $status,
            'published_at' => $status === DoctorStatus::Published ? ($doctor->published_at ?? now()) : $doctor->published_at,
        ]);

        if ($status === DoctorStatus::Published) {
            $this->trials->startIfPending($doctor);
            $this->hideImportedCopies($doctor);
        }

        $this->index->handle($doctor);
        $this->counts->handle();
        $this->sitemap->flush();

        return $doctor;
    }

    private function hideImportedCopies(Doctor $doctor): void
    {
        $number = $this->registrationDigits($doctor);

        if ($doctor->isUnclaimed() || $number === '') {
            return;
        }

        Doctor::query()->unclaimed()->where('type', $doctor->type)->where('is_listed', true)->whereNotNull('registration_number')
            ->get(['id', 'registration_number'])
            ->filter(fn (Doctor $copy): bool => $this->registrationDigits($copy) === $number)
            ->each(fn (Doctor $copy) => $copy->update(['is_listed' => false]));
    }

    private function registrationDigits(Doctor $doctor): string
    {
        return ltrim((string) preg_replace('/\D/', '', (string) $doctor->registration_number), '0');
    }

    /** Whether visitors can find and book the doctor. The doctor's own work goes on either way. */
    public function setListed(Doctor $doctor, bool $listed): void
    {
        $doctor->update(['is_listed' => $listed]);
        $this->counts->handle();
        $this->sitemap->flush();
    }
}
