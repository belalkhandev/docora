<?php

namespace App\Modules\Doctors\Services;

use App\Modules\Catalog\Actions\RefreshCatalogCountsAction;
use App\Modules\Catalog\Models\Area;
use App\Modules\Catalog\Models\City;
use App\Modules\Catalog\Models\Specialty;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Actions\RemoveUnclaimedDoctorAction;
use App\Modules\Doctors\Actions\SyncDoctorIndexAction;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Enums\DoctorType;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Models\DoctorImport;
use App\Modules\Doctors\Support\DoctorName;
use App\Modules\Doctors\Support\SpecialtyNames;
use App\Modules\Doctors\Support\VisitingHoursText;
use App\Modules\Media\Services\RemoteImage;
use App\Modules\Seo\Services\SitemapCache;
use App\Support\RichText;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final readonly class DoctorImporter
{
    private const string PHONE = 'regex:/^\+?[0-9\s\-]{5,18}$/';

    public function __construct(
        private SyncDoctorIndexAction $index,
        private DoctorDegrees $degrees,
        private DoctorProfileService $profiles,
        private RemoteImage $pictures,
        private RemoveUnclaimedDoctorAction $remove,
        private RefreshCatalogCountsAction $counts,
        private SitemapCache $sitemap,
    ) {}

    /** @return array<string, mixed> */
    public function read(string $path): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException("The file cannot be read: {$path}");
        }

        $file = json_decode((string) file_get_contents($path), true);

        if (! is_array($file)) {
            throw new InvalidArgumentException('The file is not valid JSON: '.json_last_error_msg());
        }

        $check = Validator::make($file, [
            'source' => ['required', 'string', 'max:60'],
            'collected_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'photo_hosts' => ['sometimes', 'array'],
            'photo_hosts.*' => ['string', 'regex:/^(?=.*[a-z])[a-z0-9-]+(\.[a-z0-9-]+)+$/'],
            'places' => ['sometimes', 'array'],
            'places.*.city' => ['required', 'string', 'max:80'],
            'places.*.city_bn' => ['nullable', 'string', 'max:80'],
            'places.*.area' => ['required', 'string', 'max:80'],
            'places.*.area_bn' => ['nullable', 'string', 'max:80'],
            'places.*.latitude' => ['nullable', 'numeric', 'between:20,27'],
            'places.*.longitude' => ['nullable', 'numeric', 'between:88,93'],
            'doctors' => ['required', 'array', 'list'],
        ]);

        if ($check->fails()) {
            throw new InvalidArgumentException($check->errors()->first());
        }

        return $file;
    }

    /**
     * @param  array<string, mixed>  $file
     * @param  Closure(string, string, string): void  $report
     */
    public function preview(array $file, Closure $report): void
    {
        DB::beginTransaction();

        try {
            $this->save($file, $report);
        } finally {
            DB::rollBack();
        }
    }

    /**
     * @param  array<string, mixed>  $file
     * @param  Closure(string, string, string): void  $report
     */
    public function import(array $file, Closure $report): void
    {
        $this->save($file, $report);
        $this->photos($file, $report);
        $this->refresh();
    }

    /** @return Collection<int, DoctorImport> */
    public function removable(string $source): Collection
    {
        return DoctorImport::query()->where('source', $source)->whereHas('doctor', fn ($query) => $query->unclaimed())->with('doctor')->get();
    }

    public function undo(string $source): int
    {
        $rows = $this->removable($source);

        DB::transaction(function () use ($rows): void {
            foreach ($rows as $row) {
                $doctor = $row->doctor;
                $row->delete();
                $this->remove->handle($doctor);
            }
        });

        $this->refresh();

        return $rows->count();
    }

    /** @param  Closure(string, string, string): void  $report */
    private function save(array $file, Closure $report): void
    {
        foreach ($file['places'] ?? [] as $place) {
            $this->addPlace($place);
        }

        $collectedOn = CarbonImmutable::createFromFormat('!Y-m-d', $file['collected_on']);

        foreach ($file['doctors'] as $position => $row) {
            $key = is_array($row) && is_string($row['key'] ?? null) ? $row['key'] : 'doctor '.($position + 1);

            try {
                [$result, $note] = DB::transaction(fn (): array => $this->saveDoctor($file['source'], $collectedOn, is_array($row) ? $row : [], $report));
                $report($result, $key, $note);
            } catch (InvalidArgumentException $exception) {
                $report('failed', $key, $exception->getMessage());
            } catch (Throwable $exception) {
                report($exception);
                $report('failed', $key, 'Something unexpected went wrong. The log says what.');
            }
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  Closure(string, string, string): void  $report
     * @return array{0: string, 1: string}
     */
    private function saveDoctor(string $source, CarbonImmutable $collectedOn, array $row, Closure $report): array
    {
        $this->check($row);

        $known = DoctorImport::query()->where('source', $source)->where('source_key', $row['key'])->first();

        if ($known !== null) {
            if (($row['photo'] ?? '') !== '' && $row['photo'] !== $known->photo_url) {
                $known->update(['photo_url' => $row['photo'], 'photo_error' => null]);
            }

            if ($this->addMissingBio($known->doctor, $row)) {
                return ['bio added', $known->doctor->slug];
            }

            return ['skipped', $known->doctor_id === null ? 'Removed earlier, so it is not added again.' : 'Imported earlier. The profile was not changed.'];
        }

        $type = DoctorType::from($row['type'] ?? DoctorType::Medical->value);
        [$first, $last] = DoctorName::split($row['name']);
        $chambers = array_map(fn (array $chamber): array => $this->chamber($chamber), $row['chambers']);
        $specialties = $this->specialties($row['key'], $row['specialties'], $report);
        $same = $this->sameDoctor($type, $row['registration_number'] ?? null, $first, $last, $chambers, $specialties);

        if ($same !== null) {
            return ['skipped', "Looks like a doctor who is already on Docora: {$same->slug} (id {$same->id})."];
        }

        $doctor = Doctor::query()->create([
            'slug' => DoctorName::uniqueSlug($first, $last),
            'title' => $row['title'] ?? 'Dr.',
            'first_name' => $first,
            'last_name' => $last,
            'gender' => $row['gender'] ?? null,
            'degrees' => $row['degrees'],
            'headline' => $row['headline'] ?? null,
            'bio' => RichText::html($row['bio'] ?? null),
            'registration_number' => $row['registration_number'] ?? null,
            'type' => $type,
            'languages' => [],
            'services' => [],
            'education' => [],
            'experience' => [],
            'social' => ['facebook' => '', 'youtube' => '', 'website' => '', 'linkedin' => ''],
            'status' => DoctorStatus::Published,
            'accepts_appointments' => false,
            'published_at' => now(),
            'imported_at' => $collectedOn,
        ]);
        $doctor->syncSpecialties($specialties);
        $this->degrees->sync($doctor);

        if (($row['name_bn'] ?? '') !== '') {
            $doctor->translations()->create(['locale' => 'bn', 'full_name' => $row['name_bn'], 'headline' => $row['headline_bn'] ?? null, 'bio' => RichText::html($row['bio_bn'] ?? null), 'services' => []]);
        }

        foreach ($chambers as $position => $chamber) {
            Chamber::query()->create([...$chamber, 'doctor_id' => $doctor->id, 'position' => $position + 1]);

            if ($chamber['hours_note'] !== null) {
                $report('note', $row['key'], "Visiting hours are kept as text: {$chamber['hours_note']}");
            }
        }

        $this->index->handle($doctor->refresh());

        DoctorImport::query()->create([
            'source' => $source,
            'source_key' => $row['key'],
            'doctor_id' => $doctor->id,
            'source_url' => $row['url'] ?? null,
            'photo_url' => $row['photo'] ?? null,
        ]);

        return ['added', $doctor->slug];
    }

    /** @param  array<string, mixed>  $row */
    private function addMissingBio(?Doctor $doctor, array $row): bool
    {
        if ($doctor === null || ! $doctor->isUnclaimed()) {
            return false;
        }

        $bio = RichText::html($row['bio'] ?? null);
        $banglaBio = RichText::html($row['bio_bn'] ?? null);
        $bangla = $doctor->translations()->where('locale', 'bn')->first();
        $added = false;

        if ($bio !== null && $doctor->bio === null) {
            $doctor->update(['bio' => $bio]);
            $added = true;
        }

        if ($banglaBio !== null && $bangla?->bio === null) {
            $doctor->translations()->updateOrCreate(['locale' => 'bn'], ['full_name' => $bangla->full_name ?? $row['name_bn'], 'bio' => $banglaBio]);
            $added = true;
        }

        return $added;
    }

    /** @param  array<string, mixed>  $row */
    private function check(array $row): void
    {
        $check = Validator::make($row, [
            'key' => ['required', 'string', 'max:150'],
            'url' => ['nullable', 'url', 'max:500'],
            'photo' => ['nullable', 'url:https', 'max:500'],
            'type' => ['nullable', Rule::enum(DoctorType::class)],
            'title' => ['nullable', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:110'],
            'name_bn' => ['nullable', 'required_with:bio_bn', 'string', 'max:255'],
            'gender' => ['nullable', 'in:male,female,other'],
            'degrees' => ['required', 'string', 'max:255'],
            'headline' => ['nullable', 'string', 'max:255'],
            'headline_bn' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:20000', RichText::max(3000)],
            'bio_bn' => ['nullable', 'string', 'max:20000', RichText::max(3000)],
            'registration_number' => ['nullable', 'string', 'max:40'],
            'specialties' => ['required', 'array', 'list', 'max:5'],
            'specialties.*' => ['required', 'string', 'max:80'],
            'chambers' => ['required', 'array', 'list', 'max:10'],
            'chambers.*.name' => ['required', 'string', 'max:150'],
            'chambers.*.address' => ['required', 'string', 'max:255'],
            'chambers.*.city' => ['required', 'string', 'max:80'],
            'chambers.*.area' => ['required', 'string', 'max:80'],
            'chambers.*.phone' => ['required', 'string', self::PHONE],
            'chambers.*.fee' => ['nullable', 'integer', 'between:1,100000'],
            'chambers.*.hours' => ['nullable', 'string', 'max:255'],
        ]);

        if ($check->fails()) {
            throw new InvalidArgumentException($check->errors()->first());
        }

        [$first, $last] = DoctorName::split($row['name']);

        if (mb_strlen($first) > 60 || mb_strlen($last) > 60) {
            throw new InvalidArgumentException('The name is too long.');
        }
    }

    /**
     * @param  array<string, mixed>  $chamber
     * @return array<string, mixed>
     */
    private function chamber(array $chamber): array
    {
        $area = Area::query()->where('slug', Str::slug($chamber['area']))
            ->whereHas('city', fn ($query) => $query->where('slug', Str::slug($chamber['city'])))
            ->first();

        if ($area === null) {
            throw new InvalidArgumentException("Unknown place: {$chamber['area']}, {$chamber['city']}. Add it to \"places\" in the file.");
        }

        $hours = trim((string) ($chamber['hours'] ?? ''));
        $schedule = $hours === '' ? null : VisitingHoursText::schedule($hours);

        return [
            'area_id' => $area->id,
            'name' => $chamber['name'],
            'address' => $chamber['address'],
            'phone' => $chamber['phone'],
            'fee' => $chamber['fee'] ?? null,
            'is_active' => true,
            'schedule' => $schedule ?? VisitingHoursText::week([]),
            'hours_note' => $schedule === null && $hours !== '' ? $hours : null,
            'latitude' => $area->latitude,
            'longitude' => $area->longitude,
        ];
    }

    /**
     * @param  list<string>  $names
     * @param  Closure(string, string, string): void  $report
     * @return list<int>
     */
    private function specialties(string $key, array $names, Closure $report): array
    {
        $ids = [];

        foreach ($names as $name) {
            $id = Specialty::query()->where('slug', Str::slug($name))->value('id')
                ?? Specialty::query()->where('slug', SpecialtyNames::slug($name))->value('id');

            if ($id === null) {
                $report('note', $key, "Unknown specialty, left out: {$name}");
            } else {
                $ids[] = (int) $id;
            }
        }

        if ($ids === []) {
            throw new InvalidArgumentException('None of the specialties is known: '.implode(', ', $names));
        }

        return $ids;
    }

    /**
     * @param  list<array<string, mixed>>  $chambers
     * @param  list<int>  $specialties
     */
    private function sameDoctor(DoctorType $type, ?string $registration, string $first, string $last, array $chambers, array $specialties): ?Doctor
    {
        $number = $this->digits($registration);

        if ($number !== '') {
            $same = Doctor::query()->where('type', $type)->where('registration_number', 'like', "%{$number}%")->get()
                ->first(fn (Doctor $doctor): bool => $this->digits($doctor->registration_number) === $number);

            if ($same !== null) {
                return $same;
            }
        }

        $cities = Area::query()->whereKey(array_column($chambers, 'area_id'))->pluck('city_id');

        return Doctor::query()->where('first_name', $first)->where('last_name', $last)
            ->whereHas('chambers', fn ($query) => $query
                ->whereIn('phone', array_column($chambers, 'phone'))
                ->orWhereHas('area', fn ($area) => $area->whereIn('city_id', $cities)))
            ->with('specialties')
            ->get()
            ->first(function (Doctor $doctor) use ($number, $specialties): bool {
                $other = $this->digits($doctor->registration_number);

                if ($number !== '' && $other !== '') {
                    return $number === $other;
                }

                return $doctor->specialties->isEmpty() || $doctor->specialties->pluck('id')->intersect($specialties)->isNotEmpty();
            });
    }

    private function digits(?string $registration): string
    {
        return ltrim((string) preg_replace('/\D/', '', (string) $registration), '0');
    }

    /** @param  array<string, mixed>  $place */
    private function addPlace(array $place): void
    {
        $city = City::query()->firstOrCreate(['slug' => Str::slug($place['city'])], ['name' => $place['city'], 'name_bn' => $place['city_bn'] ?? null]);

        Area::query()->firstOrCreate(['city_id' => $city->id, 'slug' => Str::slug($place['area'])], [
            'name' => $place['area'],
            'name_bn' => $place['area_bn'] ?? null,
            'latitude' => $place['latitude'] ?? null,
            'longitude' => $place['longitude'] ?? null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $file
     * @param  Closure(string, string, string): void  $report
     */
    private function photos(array $file, Closure $report): void
    {
        $missing = DoctorImport::query()
            ->where('source', $file['source'])
            ->whereNotNull('photo_url')
            ->whereHas('doctor', fn ($query) => $query->unclaimed()->whereNull('profile_photo_url'))
            ->with('doctor')
            ->get();

        foreach ($missing as $position => $row) {
            if ($position > 0) {
                Sleep::for(1)->second();
            }

            try {
                $this->pictures->download($row->photo_url, $file['photo_hosts'] ?? [], fn (UploadedFile $photo): string => $this->profiles->updatePhoto($row->doctor, $photo));
                $row->update(['photo_error' => null]);
                $report('photo', $row->source_key, 'Photo saved.');
            } catch (Throwable $exception) {
                if (! $exception instanceof RuntimeException && ! $exception instanceof ValidationException) {
                    report($exception);
                }

                $row->update(['photo_error' => Str::limit($exception->getMessage(), 480)]);
                $report('photo failed', $row->source_key, $exception->getMessage());
            }
        }
    }

    private function refresh(): void
    {
        $this->counts->handle();
        $this->sitemap->flush();
    }
}
