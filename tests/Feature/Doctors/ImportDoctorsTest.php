<?php

use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Catalog\Models\Area;
use App\Modules\Catalog\Models\City;
use App\Modules\Catalog\Models\Specialty;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Models\DoctorImport;
use App\Modules\Doctors\Support\VisitingHoursText;
use App\Modules\Media\Models\Media;
use Database\Seeders\ImportedDoctorsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;

function importFile(?Closure $change = null): string
{
    $file = json_decode((string) file_get_contents(base_path('docs/doctor-import-sample.json')), true);
    $path = tempnam(sys_get_temp_dir(), 'import');
    file_put_contents($path, json_encode($change === null ? $file : $change($file)));

    return $path;
}

function photoAnswer(): string
{
    $photo = UploadedFile::fake()->image('doctor.jpg', 80, 80);

    return (string) file_get_contents($photo->getRealPath());
}

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    Storage::fake('public');
    Sleep::fake();
    Http::preventStrayRequests();
});

it('adds the doctors of the file as call-only profiles without an account', function (): void {
    Http::fake(['photos.example.com/*' => Http::response(photoAnswer())]);

    $this->artisan('doctors:import', ['file' => importFile()])->expectsOutputToContain('kept as text: Friday morning')->assertSuccessful();

    $doctor = Doctor::query()->where('slug', 'dr-sample-person-one')->sole();
    expect($doctor->isUnclaimed())->toBeTrue()
        ->and($doctor->user_id)->toBeNull()->and($doctor->phone)->toBeNull()->and($doctor->email)->toBeNull()
        ->and($doctor->bio)->toContain('<p>This is a made-up doctor.</p>')
        ->and($doctor->translations()->sole()->bio)->toContain('হৃদরোগ')
        ->and($doctor->accepts_appointments)->toBeFalse()
        ->and($doctor->reviews_count)->toBe(0)
        ->and($doctor->imported_at->toDateString())->toBe('2026-12-29')
        ->and($doctor->specialties->pluck('slug')->all())->toBe(['medicine', 'cardiology'])
        ->and($doctor->min_fee)->toBe(600)
        ->and($doctor->profile_photo_url)->toContain('/storage/doctors/');

    [$first, $second] = $doctor->chambers()->orderBy('position')->get()->all();
    expect($first->openDay('friday'))->toBeNull()
        ->and($first->openDay('monday'))->toMatchArray(['opens_at' => '17:00', 'closes_at' => '21:00'])
        ->and($first->hours_note)->toBeNull()
        ->and($second->fee)->toBeNull()
        ->and($second->hours_note)->toBe('Friday morning, by phone only')
        ->and(array_filter(array_column($second->schedule, 'is_open')))->toBe([]);

    expect(User::query()->count())->toBe(0)->and(Area::query()->where('slug', 'sirajganj-sadar')->value('doctors_count'))->toBe(2);
    $this->get('/doctors/dr-sample-person-one')->assertOk()->assertSee('tel:01700000001', false);
});

it('saves and downloads nothing in a dry run', function (): void {
    Http::fake();

    $this->artisan('doctors:import', ['file' => importFile(), '--dry-run' => true])->expectsOutputToContain('[added] sample-person-one')->assertSuccessful();

    expect(Doctor::query()->count())->toBe(0)->and(DoctorImport::query()->count())->toBe(0)->and(City::query()->where('slug', 'sirajganj')->exists())->toBeFalse();
    Http::assertNothingSent();
});

it('changes nothing the second time, and only tries the missing photo again', function (): void {
    Http::fakeSequence('photos.example.com/*')->pushStatus(500)->push(photoAnswer());

    $this->artisan('doctors:import', ['file' => importFile()])->expectsOutputToContain('[photo failed] sample-person-one')->assertSuccessful();
    $doctor = Doctor::query()->where('slug', 'dr-sample-person-one')->sole();
    expect($doctor->profile_photo_url)->toBeNull()->and(DoctorImport::query()->whereNotNull('photo_error')->count())->toBe(1);
    $doctor->update(['headline' => 'Corrected by an admin']);

    $this->artisan('doctors:import', ['file' => importFile()])->assertSuccessful();
    $this->artisan('doctors:import', ['file' => importFile()])->assertSuccessful();

    expect(Doctor::query()->count())->toBe(2)
        ->and(Chamber::query()->count())->toBe(3)
        ->and($doctor->refresh()->headline)->toBe('Corrected by an admin')
        ->and($doctor->profile_photo_url)->not->toBeNull()
        ->and(DoctorImport::query()->whereNotNull('photo_error')->count())->toBe(0);
    Http::assertSentCount(2);
});

it('takes a photo that was added to the file after the first import', function (): void {
    Http::fake(['photos.example.com/*' => Http::response(photoAnswer())]);
    $withoutPhoto = importFile(fn (array $file): array => [...$file, 'doctors' => [Arr::except($file['doctors'][0], ['photo'])]]);

    $this->artisan('doctors:import', ['file' => $withoutPhoto])->assertSuccessful();
    $doctor = Doctor::query()->sole();
    expect($doctor->profile_photo_url)->toBeNull();

    $withPhoto = importFile(fn (array $file): array => [...$file, 'doctors' => [$file['doctors'][0]]]);
    $this->artisan('doctors:import', ['file' => $withPhoto])->assertSuccessful();
    $this->artisan('doctors:import', ['file' => $withPhoto])->assertSuccessful();

    expect($doctor->refresh()->profile_photo_url)->toContain('/storage/doctors/')->and(Doctor::query()->count())->toBe(1);
    Http::assertSentCount(1);
});

it('fills in a bio that was added to the file later, but never replaces one', function (): void {
    Http::fake(['photos.example.com/*' => Http::response(photoAnswer())]);
    $withBio = fn (?string $bio, ?string $bangla): string => importFile(function (array $file) use ($bio, $bangla): array {
        $file['doctors'] = [[...$file['doctors'][0], 'bio' => $bio, 'bio_bn' => $bangla]];

        return $file;
    });
    $bios = fn (): array => [Doctor::query()->sole()->bio, Doctor::query()->sole()->translations()->sole()->bio];

    $this->artisan('doctors:import', ['file' => $withBio(null, null)])->assertSuccessful();
    expect($bios())->toBe([null, null]);

    $this->artisan('doctors:import', ['file' => $withBio('<p><b>First</b> bio</p><script>alert(1)</script>', 'প্রথম পরিচিতি')])->expectsOutputToContain('[bio added]')->assertSuccessful();
    expect($bios()[0])->toContain('First')->not->toContain('script')->and($bios()[1])->toContain('প্রথম পরিচিতি');

    $before = $bios();
    $this->artisan('doctors:import', ['file' => $withBio('Second bio', 'দ্বিতীয় পরিচিতি')])->assertSuccessful();
    expect($bios())->toBe($before);
});

it('leaves the bio of a claimed profile alone', function (): void {
    Http::fake(['photos.example.com/*' => Http::response(photoAnswer())]);
    $this->artisan('doctors:import', ['file' => importFile(function (array $file): array {
        unset($file['doctors'][0]['bio'], $file['doctors'][0]['bio_bn']);

        return $file;
    })])->assertSuccessful();
    $doctor = Doctor::query()->where('slug', 'dr-sample-person-one')->sole();
    $doctor->update(['user_id' => User::factory()->create()->id, 'claimed_at' => now()]);

    $this->artisan('doctors:import', ['file' => importFile()])->assertSuccessful();

    expect($doctor->refresh()->bio)->toBeNull();
});

it('takes photos only from the hosts the file names', function (): void {
    Http::fake();

    $this->artisan('doctors:import', ['file' => importFile(fn (array $file): array => [...$file, 'photo_hosts' => ['other.example.com']])])
        ->expectsOutputToContain('may not be taken from this link')->assertSuccessful();

    Http::assertNothingSent();
});

it('leaves out a doctor who is already on Docora', function (array $doctor, bool $sameTown): void {
    Http::fake(['*' => Http::response(photoAnswer())]);
    $this->artisan('doctors:import', ['file' => importFile(fn (array $file): array => [...$file, 'doctors' => [$file['doctors'][1]]])]);
    $own = Doctor::factory()->create($doctor);
    $own->syncSpecialties([Specialty::query()->where('slug', 'cardiology')->value('id')]);
    Chamber::factory()->create(['doctor_id' => $own->id, ...($sameTown ? ['area_id' => Area::query()->where('slug', 'sirajganj-sadar')->value('id')] : [])]);

    $this->artisan('doctors:import', ['file' => importFile()])->expectsOutputToContain("already on Docora: {$own->slug}")->assertSuccessful();

    expect(Doctor::query()->unclaimed()->count())->toBe(1);
})->with([
    'same BMDC number' => [['registration_number' => 'a 00001'], false],
    'same name in the same town, number unknown' => [['first_name' => 'Sample Person', 'last_name' => 'One', 'registration_number' => null], true],
]);

it('goes on after a bad row and says what is wrong', function (): void {
    Http::fake(['*' => Http::response(photoAnswer())]);
    $path = importFile(function (array $file): array {
        $file['doctors'][0]['specialties'] = ['Moon medicine'];
        $file['doctors'][] = ['key' => 'no-phone', 'name' => 'Sample Person Three'];
        $file['doctors'][] = [...$file['doctors'][1], 'key' => 'no-place', 'name' => 'Sample Person Four', 'chambers' => [[...$file['doctors'][1]['chambers'][0], 'area' => 'Nowhere']]];

        return $file;
    });

    $this->artisan('doctors:import', ['file' => $path])
        ->expectsOutputToContain('None of the specialties is known: Moon medicine')
        ->expectsOutputToContain('[failed] no-phone')
        ->expectsOutputToContain('Unknown place: Nowhere')
        ->assertSuccessful();

    expect(Doctor::query()->sole()->slug)->toBe('dr-sample-person-two');
});

it('stops at a file it cannot use', function (Closure $path): void {
    $this->artisan('doctors:import', ['file' => $path()])->assertFailed();
    expect(Doctor::query()->count())->toBe(0);
})->with([
    'missing file' => [fn (): string => '/nowhere/doctors.json'],
    'address of a server as photo host' => [fn (): string => importFile(fn (array $file): array => [...$file, 'photo_hosts' => ['127.0.0.1']])],
    'date in the future' => [fn (): string => importFile(fn (array $file): array => [...$file, 'collected_on' => now()->addDay()->toDateString()])],
]);

it('removes only unclaimed profiles with their photos, and never brings back a removed doctor', function (): void {
    Http::fake(['*' => Http::response(photoAnswer())]);
    $this->artisan('doctors:import', ['file' => importFile()]);
    $claimed = Doctor::query()->where('slug', 'dr-sample-person-two')->sole();
    $claimed->update(['claimed_at' => now()]);

    $this->artisan('doctors:import', ['file' => importFile(), '--undo' => true, '--dry-run' => true])->expectsOutputToContain('1 imported profiles')->assertSuccessful();
    expect(Doctor::query()->count())->toBe(2);

    $this->artisan('doctors:import', ['file' => importFile(), '--undo' => true])->expectsConfirmation('Remove these profiles and their photos for good?', 'yes')->assertSuccessful();
    expect(Doctor::query()->sole()->id)->toBe($claimed->id)
        ->and(Media::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles('doctors'))->toBe([]);

    $this->artisan('doctors:import', ['file' => importFile()]);
    Doctor::query()->where('slug', 'dr-sample-person-one')->sole()->delete();

    $this->artisan('doctors:import', ['file' => importFile()])->expectsOutputToContain('Removed earlier')->assertSuccessful();
    expect(Doctor::query()->count())->toBe(1);
});

it('reads clear visiting hours', function (string $text, array $days, string $opens, string $closes): void {
    $open = array_values(array_filter(VisitingHoursText::schedule($text) ?? [], fn (array $day): bool => $day['is_open']));

    expect(array_column($open, 'day'))->toBe($days)->and($open[0])->toMatchArray(['opens_at' => $opens, 'closes_at' => $closes]);
})->with([
    ['5pm to 9pm (Closed: Friday)', ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday'], '17:00', '21:00'],
    ['Sat, Mon & Wed 4:30 PM - 8 PM', ['saturday', 'monday', 'wednesday'], '16:30', '20:00'],
    ['Sunday to Thursday, 9am-12pm', ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday'], '09:00', '12:00'],
    ['Every day 10am to 1pm', ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'], '10:00', '13:00'],
    ['Thu - Sat 3pm to 5pm', ['saturday', 'thursday', 'friday'], '15:00', '17:00'],
]);

it('does not guess unclear visiting hours', function (string $text): void {
    expect(VisitingHoursText::schedule($text))->toBeNull();
})->with(['5pm to 9pm', '4pm to 6pm & 7pm to 9pm (Closed: Friday)', 'Every day except Friday 5pm to 9pm', '9pm to 5pm every day', 'Call for the time', 'Monday evening', '5pm to 9pm (Closed: Eid)']);

it('keeps two doctors with the same name apart', function (array $first, array $second, int $doctors): void {
    $file = importFile(function (array $file) use ($first, $second): array {
        $row = ['name' => 'Sample Same Name', ...Arr::except($file['doctors'][1], ['name'])];

        return [...$file, 'doctors' => [[...$row, 'key' => 'one', ...$first], [...$row, 'key' => 'two', ...$second]]];
    });

    $this->artisan('doctors:import', ['file' => $file])->assertSuccessful();

    expect(Doctor::query()->count())->toBe($doctors);
})->with([
    'different BMDC numbers' => [['registration_number' => 'A-00011'], ['registration_number' => 'A-00012'], 2],
    'no number, another specialty' => [['specialties' => ['Urology']], ['specialties' => ['Orthopedics']], 2],
    'no number, the same specialty' => [['specialties' => ['Urology']], ['specialties' => ['Urology']], 1],
]);

it('imports the file on the server when the seeder is run by hand', function (): void {
    Http::fake(['*' => Http::response(photoAnswer())]);
    $storage = sys_get_temp_dir().'/'.uniqid('storage');
    $this->app->useStoragePath($storage);

    expect(fn () => $this->seed(ImportedDoctorsSeeder::class))->toThrow(RuntimeException::class, 'Put the doctors file here first');

    File::ensureDirectoryExists($storage.'/app/private/imports');
    File::copy(importFile(), $storage.'/app/private/imports/doctors.json');
    $this->seed(ImportedDoctorsSeeder::class);
    $this->seed(ImportedDoctorsSeeder::class);

    expect(Doctor::query()->unclaimed()->count())->toBe(2);

    File::put($storage.'/app/private/imports/doctors.json', '{}');
    expect(fn () => $this->seed(ImportedDoctorsSeeder::class))->toThrow(RuntimeException::class, 'nothing was imported');

    File::deleteDirectory($storage);
});

it('is not part of the default or the live seeding', function (string $seeder): void {
    expect((string) file_get_contents(database_path("seeders/{$seeder}.php")))->not->toContain('ImportedDoctorsSeeder');
})->with(['DatabaseSeeder', 'ProductionSeeder']);
