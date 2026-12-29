<?php

use App\Modules\Auth\Models\User;
use App\Modules\Billing\Services\DoctorAccess;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Catalog\Models\Specialty;
use App\Modules\Desktop\Services\ProfileService;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;

function specialtiesPayload(array $specialties): array
{
    return [
        'title' => 'Dr.', 'first_name' => 'Nadia', 'last_name' => 'Karim', 'specialties' => $specialties, 'degrees' => 'MBBS',
        'years_of_experience' => 5, 'languages' => ['Bangla'], 'services' => [], 'education' => [], 'experience' => [], 'social' => [],
    ];
}

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->user = User::factory()->create();
    $this->doctor = Doctor::factory()->withSpecialties('cardiology')->create(['user_id' => $this->user->id, 'slug' => 'dr-many']);
});

it('saves several specialties in the order the doctor picked', function (): void {
    $this->actingAs($this->user)->put('/dashboard/profile', specialtiesPayload(['neurology', 'cardiology', 'medicine']))->assertSessionHasNoErrors();

    expect($this->doctor->refresh()->specialties->pluck('slug')->all())->toBe(['neurology', 'cardiology', 'medicine'])
        ->and($this->doctor->search_text)->toContain('Neurology')->toContain('Cardiology')->toContain('Medicine');

    foreach (['neurology', 'cardiology', 'medicine'] as $slug) {
        $this->getJson("/api/v1/doctors?specialty={$slug}")->assertOk()->assertJsonPath('data.0.slug', 'dr-many');
        expect(Specialty::query()->where('slug', $slug)->value('doctors_count'))->toBe(1);
    }

    $this->withUnencryptedCookie('locale', 'bn')->get('/doctors/dr-many')->assertOk()->assertSee('স্নায়ুরোগ, হৃদরোগ, মেডিসিন');
});

it('drops a removed specialty from search and counts', function (): void {
    $this->actingAs($this->user)->put('/dashboard/profile', specialtiesPayload(['cardiology', 'medicine']))->assertSessionHasNoErrors();
    $this->actingAs($this->user)->put('/dashboard/profile', specialtiesPayload(['medicine']))->assertSessionHasNoErrors();

    expect($this->doctor->refresh()->specialties->pluck('slug')->all())->toBe(['medicine'])
        ->and(Specialty::query()->where('slug', 'cardiology')->value('doctors_count'))->toBe(0);

    $this->getJson('/api/v1/doctors?specialty=cardiology')->assertOk()->assertJsonCount(0, 'data');
});

it('rejects an invalid specialty list', function (array $specialties, string $field): void {
    $this->actingAs($this->user)->put('/dashboard/profile', specialtiesPayload($specialties))->assertSessionHasErrors($field);

    expect($this->doctor->refresh()->specialties->pluck('slug')->all())->toBe(['cardiology']);
})->with([
    'empty' => [[], 'specialties'],
    'duplicate' => [['medicine', 'medicine'], 'specialties.0'],
    'unknown' => [['medicine', 'nope'], 'specialties.1'],
    'too many' => [['medicine', 'cardiology', 'neurology', 'gynecology', 'psychiatry', 'dermatology'], 'specialties'],
]);

it('keeps the single specialty fields the desktop app reads', function (): void {
    $this->doctor->syncSpecialties(Specialty::idsFor(['medicine', 'gynecology']));

    expect(app(ProfileService::class)->for($this->user, $this->doctor->refresh(), new DoctorScope($this->doctor->id))['doctor'])
        ->toMatchArray(['specialty' => 'gynecology', 'specialty_name' => 'Medicine, Gynecology', 'specialties' => ['medicine', 'gynecology']]);
});

it('asks for a specialty before the profile counts as complete', function (): void {
    expect(app(DoctorAccess::class)->gaps($this->doctor))->not->toHaveKey('specialties');

    $this->doctor->syncSpecialties([]);

    expect(app(DoctorAccess::class)->gaps($this->doctor))->toHaveKey('specialties', 'Specialty');
});

it('shows the public profile of a doctor without a specialty', function (): void {
    $this->doctor->syncSpecialties([]);

    $this->get('/doctors/dr-many')->assertOk();
    $this->get('/doctors')->assertOk();
});
