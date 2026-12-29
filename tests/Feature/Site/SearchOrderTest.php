<?php

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Actions\SyncDoctorIndexAction;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Models\Catalog\Investigation;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Repositories\CatalogRepository;
use App\Modules\Prescriptions\Services\DrugService;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
});

function searchAdmin(): User
{
    return User::factory()->role(UserRole::Admin)->create();
}

function listedDoctor(string $first, string $last, array $attributes = []): Doctor
{
    $doctor = Doctor::factory()->withSpecialties('cardiology')->create(['first_name' => $first, 'last_name' => $last, ...$attributes]);
    Chamber::factory()->create(['doctor_id' => $doctor->id]);
    app(SyncDoctorIndexAction::class)->handle($doctor);

    return $doctor;
}

it('lists clinical items with the exact name first, then names that start with it, then the rest', function (string $term, array $names): void {
    foreach (['A Zeta', 'Zeta scan', 'Zeta'] as $name) {
        Investigation::query()->create(['en' => $name]);
    }
    foreach (['ক জেটা', 'জেটা স্ক্যান', 'জেটা'] as $index => $name) {
        Investigation::query()->create(['en' => 'Other '.$index, 'bn' => $name]);
    }

    $this->actingAs(searchAdmin())->get("/admin/catalog/investigation?search={$term}")
        ->assertInertia(fn (Assert $page) => $page->where('items.data', fn ($items): bool => collect($items)->map(fn ($item) => $item['bn'] ?? $item['en'])->all() === $names));

    expect(app(CatalogRepository::class)->search(CatalogKind::Investigation, Doctor::factory()->create()->id, $term, 1))->toHaveCount(1);
})->with([
    ['zeta', ['Zeta', 'Zeta scan', 'A Zeta']],
    ['জেটা', ['জেটা', 'জেটা স্ক্যান', 'ক জেটা']],
]);

it('takes percent and underscore signs in a search as plain text', function (): void {
    Investigation::query()->create(['en' => 'Zeta 50% dilution']);
    Investigation::query()->create(['en' => 'Zeta 50 dilution']);

    $this->actingAs(searchAdmin())->get('/admin/catalog/investigation?search='.urlencode('50%'))
        ->assertInertia(fn (Assert $page) => $page->has('items.data', 1)->where('items.data.0.en', 'Zeta 50% dilution'));
});

it('finds doctors in the admin list by full name, part of a name and specialty', function (): void {
    listedDoctor('Aminul', 'Zahidul Karim');
    listedDoctor('Zahid', 'Hasan Khan');
    listedDoctor('Zahid', 'Hasan');
    $this->actingAs(searchAdmin());

    $names = fn (string $term): array => collect($this->get('/admin/doctors?q='.urlencode($term))->inertiaProps('doctors.data'))->map(fn (array $doctor): string => "{$doctor['firstName']} {$doctor['lastName']}")->all();

    expect($names('zahid hasan'))->toBe(['Zahid Hasan', 'Zahid Hasan Khan'])
        ->and($names('ahid'))->toHaveCount(3)
        ->and($names('zahidul'))->toBe(['Aminul Zahidul Karim'])
        ->and($names('cardio'))->toHaveCount(3);
});

it('shows the best name match first in the public directory unless the visitor chose an order', function (): void {
    listedDoctor('Abul Zubayer', 'Qazwin', ['rating' => 5, 'years_of_experience' => 30, 'slug' => 'contains']);
    listedDoctor('Zubayer Qazwin', 'Khan', ['rating' => 4, 'years_of_experience' => 20, 'slug' => 'starts']);
    listedDoctor('Zubayer', 'Qazwin', ['rating' => 1, 'years_of_experience' => 10, 'slug' => 'exact']);

    $slugs = fn (string $query): array => array_column($this->getJson("/api/v1/doctors?{$query}")->assertOk()->json('data'), 'slug');

    expect($slugs('q=zubayer+qazwin'))->toBe(['exact', 'starts', 'contains'])
        ->and($slugs('q=ubaye'))->toBe(['contains', 'starts', 'exact'])
        ->and($slugs('q=zubayer+qazwin&sort=experience'))->toBe(['contains', 'starts', 'exact']);
});

it('finds a doctor by a name typed in Bangla', function (): void {
    $doctor = listedDoctor('Rahim', 'Uddin', ['slug' => 'rahim']);
    listedDoctor('Karim', 'Uddin', ['slug' => 'karim']);
    $doctor->translations()->create(['locale' => 'bn', 'full_name' => 'রহিম উদ্দিন']);
    app(SyncDoctorIndexAction::class)->handle($doctor->refresh());

    $this->getJson('/api/v1/doctors?q='.urlencode('রহিম'))->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'rahim');
});

it('orders a doctor\'s patients, prescriptions and appointments by the best match', function (): void {
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id]);
    $chamber = Chamber::factory()->create(['doctor_id' => $doctor->id]);
    $names = ['Rahela', 'Rahela Khatun', 'Mst Rahela'];

    foreach ($names as $index => $name) {
        $patient = sharedPatient($doctor, ['name' => $name, 'phone' => '0171122334'.$index]);
        Prescription::query()->create(['doctor_id' => $doctor->id, 'patient_id' => $patient->id, 'date' => today()]);
        Appointment::factory()->create(['doctor_id' => $doctor->id, 'chamber_id' => $chamber->id, 'patient_name' => $name, 'date' => today()->subDays($index)]);
    }

    $this->actingAs($user);
    $this->getJson('/dashboard/rx-api/patients?q=rahela')->assertJsonPath('data.*.name', $names);
    $this->get('/dashboard/prescriptions/patients?search=rahela')->assertInertia(fn (Assert $page) => $page->where('patients.data', fn ($rows): bool => collect($rows)->pluck('name')->all() === $names));
    $this->get('/dashboard/prescriptions?search=rahela')->assertInertia(fn (Assert $page) => $page->where('prescriptions.data', fn ($rows): bool => collect($rows)->pluck('patient.name')->all() === $names));
    $this->get('/dashboard/appointments?view=all&search=rahela')->assertInertia(fn (Assert $page) => $page->where('appointments', fn ($rows): bool => collect($rows)->pluck('patient_name')->all() === $names));
});

it('puts the bill with the typed number before bills that only contain it', function (): void {
    $owner = User::factory()->role(UserRole::Organization)->create();
    Organization::factory()->withOwner($owner)->create(['type' => 'hospital']);
    $this->actingAs($owner);

    foreach (['01711111111', '01822222222', '01922222222'] as $phone) {
        $this->postJson('/org/bills', ['request_key' => (string) Str::uuid(), 'patient_name' => 'Karim', 'patient_phone' => $phone, 'items' => [['kind' => 'other', 'name' => 'Dressing', 'quantity' => 1, 'unit_price' => 100]]])->assertCreated();
    }

    $this->get('/org/bills?search=2')->assertInertia(fn (Assert $page) => $page->has('bills', 2)->where('bills.0.number', 'B-00002')->where('bills.1.number', 'B-00003'));
    $this->get('/org/bills?search=1')->assertInertia(fn (Assert $page) => $page->has('bills', 3)->where('bills.0.number', 'B-00001'));
});

it('keeps an exact medicine name above one the doctor uses more', function (): void {
    $doctor = Doctor::factory()->create();
    foreach (['Xenapa', 'Napa Extend', 'Napa Rapid', 'Napa'] as $brand) {
        Drug::query()->create(['brand' => $brand, 'generic' => 'Paracetamol', 'form' => 'Tab.', 'strength' => '500 mg', 'classes' => []]);
    }
    $patient = sharedPatient($doctor, ['name' => 'Rahela']);
    foreach (['Tab. Napa Rapid 500 mg', 'Tab. Xenapa 500 mg'] as $name) {
        Prescription::query()->create(['doctor_id' => $doctor->id, 'patient_id' => $patient->id, 'status' => 'finalized', 'date' => today(), 'content' => ['medicines' => [
            ['name' => $name, 'generic' => 'Paracetamol', 'steps' => [['frequency' => '1+0+1', 'instruction' => '', 'duration' => '5 days']]],
        ]]]);
    }

    expect(array_column(app(DrugService::class)->search('napa', 8, $doctor->id), 'brand'))->toBe(['Napa', 'Napa Rapid', 'Napa Extend', 'Xenapa']);
});
