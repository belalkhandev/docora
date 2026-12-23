<?php

use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Assistants\Models\Assistant;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Portal\Services\PortalRecords;
use App\Modules\Prescriptions\Models\DoctorPatient;
use App\Modules\Prescriptions\Models\Patient;
use App\Modules\Prescriptions\Models\PatientVital;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Services\DosageSuggestionService;
use App\Modules\Prescriptions\Support\RxDefaults;
use Inertia\Testing\AssertableInertia as Assert;

function deletingDoctor(): array
{
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id]);

    return [$user, $doctor, Chamber::factory()->create(['doctor_id' => $doctor->id])];
}

function writtenRx(Doctor $doctor, Patient $patient, string $status = 'finalized', array $attributes = []): Prescription
{
    static $number = 0;

    return Prescription::query()->create([
        'doctor_id' => $doctor->id, 'patient_id' => $patient->id, 'status' => $status,
        'number' => $status === 'draft' ? null : sprintf('RX-9%05d', ++$number),
        'revision' => 1, 'lock_version' => 1, 'date' => now()->toDateString(), 'finalized_at' => $status === 'draft' ? null : now(),
        'content' => [...RxDefaults::content(), 'medicines' => [[
            'name' => 'Tab. Napa 500 mg', 'generic' => 'Paracetamol', 'note' => '', 'custom' => false,
            'steps' => [['frequency' => '1+1+1', 'instruction' => 'After meal', 'duration' => '5 days']],
        ]]],
        ...$attributes,
    ]);
}

beforeEach(fn () => $this->seed([CatalogSeeder::class]));

it('soft deletes a prescription of any status and takes it out of every list', function (string $status): void {
    [$user, $doctor] = deletingDoctor();
    $patient = sharedPatient($doctor, ['name' => 'Rahela Khatun', 'phone' => '01711223344']);
    $kept = writtenRx($doctor, $patient);
    $deleted = writtenRx($doctor, $patient, $status, ['finalized_at' => $status === 'draft' ? null : now()->subDays(3)]);
    $this->actingAs($user);

    $this->deleteJson("/dashboard/rx-api/prescriptions/{$deleted->id}")->assertNoContent();

    $this->assertSoftDeleted($deleted);
    $this->get('/dashboard/prescriptions')->assertInertia(fn (Assert $page) => $page
        ->has('prescriptions.data', 1)->where('prescriptions.data.0.id', $kept->id)
        ->where('overview.drafts', 0)->where('overview.voided', 0));
    $this->getJson("/dashboard/rx-api/prescriptions?search={$deleted->ref}")->assertJsonPath('meta.total', 0);
    $this->getJson("/dashboard/rx-api/prescriptions/{$deleted->id}")->assertNotFound();
    $this->get("/dashboard/prescriptions/patients/{$patient->id}")->assertInertia(fn (Assert $page) => $page
        ->has('prescriptions', 1)->where('prescriptions.0.id', $kept->id));
    $this->get('/dashboard/prescriptions/patients')->assertInertia(fn (Assert $page) => $page->where('patients.data.0.visits', 1));
    expect(array_column(app(PortalRecords::class)->prescriptions(Patient::query()->get()), 'id'))->toBe([$kept->id]);
})->with(['draft', 'finalized', 'voided']);

it('refuses to delete for assistants and other doctors', function (): void {
    [, $doctor, $chamber] = deletingDoctor();
    [$otherUser] = deletingDoctor();
    $patient = sharedPatient($doctor, ['name' => 'Rahela Khatun', 'phone' => '01711223344']);
    $rx = writtenRx($doctor, $patient, attributes: ['chamber_id' => $chamber->id]);

    $assistantUser = User::factory()->role(UserRole::Assistant)->create();
    $assistant = Assistant::query()->create(['doctor_id' => $doctor->id, 'user_id' => $assistantUser->id, 'permissions' => array_column(AssistantPermission::cases(), 'value')]);
    $assistant->chambers()->sync([$chamber->id]);

    $this->actingAs($assistantUser);
    $this->deleteJson("/api/v1/doctor/rx/prescriptions/{$rx->id}")->assertForbidden();
    $this->deleteJson("/api/v1/doctor/rx/patients/{$patient->id}")->assertForbidden();

    $this->actingAs($otherUser);
    $this->deleteJson("/dashboard/rx-api/prescriptions/{$rx->id}")->assertNotFound();
    $this->deleteJson("/dashboard/rx-api/patients/{$patient->id}")->assertNotFound();

    $this->assertNotSoftDeleted($rx);
    $this->assertNotSoftDeleted(DoctorPatient::query()->where('doctor_id', $doctor->id)->sole());
});

it('deletes a patient with their prescriptions and vital signs for this doctor only', function (): void {
    [$user, $doctor] = deletingDoctor();
    [$otherUser, $otherDoctor] = deletingDoctor();
    $patient = sharedPatient($doctor, ['name' => 'Rahela Khatun', 'phone' => '01711223344']);
    sharedPatient($otherDoctor, ['name' => 'Rahela Khatun', 'phone' => '01711223344']);
    $rx = writtenRx($doctor, $patient);
    $otherRx = writtenRx($otherDoctor, $patient);
    $vital = PatientVital::query()->create(['doctor_id' => $doctor->id, 'patient_id' => $patient->id, 'heart_rate' => 72]);

    $this->actingAs($user)->deleteJson("/dashboard/rx-api/patients/{$patient->id}")->assertNoContent();

    $this->assertSoftDeleted($rx);
    $this->assertSoftDeleted($vital);
    $this->assertSoftDeleted('doctor_patient', ['doctor_id' => $doctor->id, 'patient_id' => $patient->id]);
    $this->get('/dashboard/prescriptions/patients')->assertInertia(fn (Assert $page) => $page->has('patients.data', 0));
    $this->get("/dashboard/prescriptions/patients/{$patient->id}")->assertNotFound();
    $this->getJson('/dashboard/rx-api/patients?q=rahela')->assertJsonCount(0, 'data');
    $this->getJson('/dashboard/rx-api/prescriptions')->assertJsonPath('meta.total', 0);
    $this->get('/dashboard/sms/send')->assertInertia(fn (Assert $page) => $page->has('patients', 0));

    $this->actingAs($otherUser);
    $this->get('/dashboard/prescriptions/patients')->assertInertia(fn (Assert $page) => $page->has('patients.data', 1));
    $this->getJson('/dashboard/rx-api/prescriptions')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $otherRx->id);
});

it('starts a clean record when a deleted patient is added again', function (): void {
    [$user, $doctor] = deletingDoctor();
    $this->actingAs($user);
    $input = ['name' => 'Rahela Khatun', 'gender' => 'female', 'phone' => '01711223344'];
    $first = $this->postJson('/dashboard/rx-api/patients', [...$input, 'notes' => 'Old note', 'allergies' => ['Penicillin']])->assertCreated()->json('data');
    writtenRx($doctor, Patient::query()->findOrFail($first['id']));
    PatientVital::query()->create(['doctor_id' => $doctor->id, 'patient_id' => $first['id'], 'heart_rate' => 72]);
    $this->deleteJson("/dashboard/rx-api/patients/{$first['id']}")->assertNoContent();

    $someoneElse = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Karim Uddin', 'gender' => 'male', 'phone' => '01799999999'])->assertCreated()->json('data');
    $again = $this->postJson('/dashboard/rx-api/patients', [...$input, 'city' => 'Dhaka'])->assertCreated()->json('data');

    expect($someoneElse['code'])->not->toBe($first['code'])
        ->and($again['code'])->toBe($first['code'])
        ->and($again['city'])->toBe('Dhaka')
        ->and($again['notes'])->toBeNull();
    $this->get("/dashboard/prescriptions/patients/{$again['id']}")->assertInertia(fn (Assert $page) => $page
        ->has('prescriptions', 0)->has('vitals', 0)->has('patient.allergies', 0));
});

it('stops suggesting doses from a deleted prescription at once', function (): void {
    [$user, $doctor] = deletingDoctor();
    $rx = writtenRx($doctor, sharedPatient($doctor, ['name' => 'Rahela Khatun', 'phone' => '01711223344']));
    $dosages = app(DosageSuggestionService::class);
    expect($dosages->usedCounts($doctor->id))->not->toBeEmpty();

    $this->actingAs($user)->deleteJson("/dashboard/rx-api/prescriptions/{$rx->id}")->assertNoContent();

    expect($dosages->usedCounts($doctor->id))->toBeEmpty();
});

it('shows the printed code of a deleted prescription as cancelled', function (): void {
    [$user, $doctor] = deletingDoctor();
    $rx = writtenRx($doctor, sharedPatient($doctor, ['name' => 'Rahela Khatun', 'phone' => '01711223344']));
    $this->actingAs($user)->deleteJson("/dashboard/rx-api/prescriptions/{$rx->id}")->assertNoContent();

    $this->withUnencryptedCookie('locale', 'en')->get("/rx/{$rx->uuid}")
        ->assertOk()->assertSee('This prescription was cancelled')->assertDontSee('Napa');
});
