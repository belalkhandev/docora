<?php

declare(strict_types=1);

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Models\RxTerm;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Support\RxDefaults;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

function rxDoctor(): array
{
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id]);
    $chamber = Chamber::factory()->create(['doctor_id' => $doctor->id]);

    return [$user, $doctor, $chamber];
}

function rxContent(array $overrides = []): array
{
    return [
        ...RxDefaults::content(),
        'complaints' => [['text' => 'Fever', 'duration' => '3 days', 'note' => '']],
        'diagnoses' => [['text' => 'Viral fever', 'certainty' => 'confirmed']],
        'medicines' => [[
            'name' => 'Tab. Napa 500 mg', 'generic' => 'Paracetamol', 'note' => '', 'custom' => false,
            'steps' => [['frequency' => '1+1+1', 'instruction' => 'After meal', 'duration' => '5 days']],
        ]],
        ...$overrides,
    ];
}

function draftPayload(array $draft, array $content): array
{
    return ['content' => $content, 'date' => $draft['date'], 'lock_version' => $draft['lock_version'], 'chamber_id' => $draft['chamber_id']];
}

beforeEach(function (): void {
    $this->seed([CatalogSeeder::class]);

    foreach ([
        ['Napa', 'Paracetamol', 'Tablet', '500 mg', ['Analgesic']],
        ['Napasin', 'Pantoprazole', 'Tablet', '20 mg', ['PPI']],
        ['Lipitor', 'Atorvastatin', 'Tablet', '10 mg', ['Statin']],
        ['Moxacil', 'Amoxicillin', 'Capsule', '500 mg', ['Penicillin', 'Antibiotic']],
    ] as [$brand, $generic, $form, $strength, $classes]) {
        Drug::query()->create(compact('brand', 'generic', 'form', 'strength', 'classes'));
    }

    RxTerm::query()->create(['type' => 'investigation', 'name' => 'Complete Blood Count']);
});

it('creates patients and a draft that is reused for the same patient', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);

    $patient = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Rahela Khatun', 'gender' => 'female', 'phone' => '01711223344', 'age' => '45y'])
        ->assertCreated()->assertJsonPath('data.code', 'PT-00001')->json('data');

    $first = $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $patient['id']])->assertCreated()->json('data');
    $second = $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $patient['id']])->json('data');

    expect($second['id'])->toBe($first['id'])
        ->and($first['status'])->toBe('draft')
        ->and($first['content']['followUp']['mode'])->toBe('none');

    $this->getJson('/dashboard/rx-api/patients?q=rahela')->assertJsonCount(1, 'data');
    $this->postJson('/dashboard/rx-api/patients', ['name' => 'X'])->assertUnprocessable();
});

it('starts from an appointment, saves with optimistic locking and finalizes', function (): void {
    [$user, , $chamber] = rxDoctor();
    $appointment = Appointment::factory()->create(['chamber_id' => $chamber->id, 'patient_name' => 'Karim', 'patient_phone' => '01711000111']);
    $this->actingAs($user);

    $draft = $this->postJson('/dashboard/rx-api/prescriptions', ['appointment_id' => $appointment->id])->assertCreated()->json('data');
    expect($draft['patient']['name'])->toBe('Karim')->and($draft['appointment_id'])->toBe($appointment->id);

    $saved = $this->putJson("/dashboard/rx-api/prescriptions/{$draft['id']}", draftPayload($draft, rxContent()))->assertOk()->json('data');
    expect($saved['lock_version'])->toBe($draft['lock_version'] + 1)->and($saved['content']['diagnoses'][0]['text'])->toBe('Viral fever');

    $this->putJson("/dashboard/rx-api/prescriptions/{$draft['id']}", draftPayload($draft, rxContent()))->assertStatus(409);

    $final = $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/finalize")->assertOk()->json('data');
    expect($final['status'])->toBe('finalized')->and($final['number'])->toStartWith('RX-');

    $this->putJson("/dashboard/rx-api/prescriptions/{$draft['id']}", draftPayload($saved, rxContent()))->assertStatus(409);
    $this->getJson('/dashboard/rx-api/prescriptions/written')->assertJson(['data' => [$appointment->id]]);
});

it('refuses to finalize an empty prescription and rejects malformed content', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);
    $patient = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Empty', 'gender' => 'male'])->json('data');
    $draft = $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $patient['id']])->json('data');

    $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/finalize")->assertUnprocessable()->assertJsonValidationErrors('content');

    $bad = rxContent(['diagnoses' => [['text' => 'X', 'certainty' => 'maybe']]]);
    $this->putJson("/dashboard/rx-api/prescriptions/{$draft['id']}", draftPayload($draft, $bad))->assertUnprocessable()->assertJsonValidationErrors('content.diagnoses.0.certainty');
});

it('amends a finalized prescription and voids the original when the amendment is saved', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);
    $patient = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Amend Me', 'gender' => 'female'])->json('data');
    $draft = $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $patient['id']])->json('data');
    $this->putJson("/dashboard/rx-api/prescriptions/{$draft['id']}", draftPayload($draft, rxContent()));
    $original = $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/finalize")->json('data');

    $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/amend", [])->assertUnprocessable();
    $amendment = $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/amend", ['reason' => 'Dose correction'])->assertCreated()->json('data');

    expect($amendment['revision'])->toBe(2)->and($amendment['amends_id'])->toBe($original['id'])->and($amendment['status'])->toBe('draft');

    $again = $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/amend", ['reason' => 'Dose correction'])->json('data');
    expect($again['id'])->toBe($amendment['id']);

    $final = $this->postJson("/dashboard/rx-api/prescriptions/{$amendment['id']}/finalize")->json('data');
    expect($final['number'])->toEndWith('-R2')
        ->and(Prescription::query()->find($original['id'])->status->value)->toBe('voided');
});

it('voids a saved prescription only with a reason', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);
    $patient = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Void Me', 'gender' => 'male'])->json('data');
    $draft = $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $patient['id']])->json('data');

    $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/void", ['reason' => 'x'])->assertUnprocessable();

    $this->putJson("/dashboard/rx-api/prescriptions/{$draft['id']}", draftPayload($draft, rxContent()));
    $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/finalize");

    $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/void", [])->assertUnprocessable();
    $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/void", ['reason' => 'Wrong patient'])->assertOk()->assertJsonPath('data.status', 'voided');
});

it('lists with filters, overview counts and isolates doctors', function (): void {
    [$user] = rxDoctor();
    [$other] = rxDoctor();
    $this->actingAs($other);
    $foreignPatient = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Foreign', 'gender' => 'male'])->json('data');
    $foreign = $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $foreignPatient['id']])->json('data');

    $this->actingAs($user);
    $a = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Alpha One', 'gender' => 'male', 'phone' => '01700000001'])->json('data');
    $b = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Beta Two', 'gender' => 'female', 'phone' => '01700000002'])->json('data');
    $draftA = $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $a['id']])->json('data');
    $draftB = $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $b['id']])->json('data');
    $this->putJson("/dashboard/rx-api/prescriptions/{$draftB['id']}", draftPayload($draftB, rxContent()));
    $this->postJson("/dashboard/rx-api/prescriptions/{$draftB['id']}/finalize");

    $this->getJson('/dashboard/rx-api/prescriptions')->assertJsonPath('meta.total', 2);
    $this->getJson('/dashboard/rx-api/prescriptions?status=finalized')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.diagnoses.0', 'Viral fever');
    $this->getJson('/dashboard/rx-api/prescriptions?search=alpha')->assertJsonPath('meta.total', 1);
    $this->getJson('/dashboard/rx-api/prescriptions?search=01700000002')->assertJsonPath('meta.total', 1);
    $this->getJson('/dashboard/rx-api/prescriptions/overview')->assertJsonPath('data.drafts', 1)->assertJsonPath('data.finalized_today', 1);

    $this->getJson("/dashboard/rx-api/prescriptions/{$foreign['id']}")->assertNotFound();
    $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $foreignPatient['id']])->assertNotFound();
    expect($draftA['id'])->not->toBe($foreign['id']);
});

it('searches drugs and flags allergy conflicts', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);

    $this->getJson('/dashboard/rx-api/drugs?q=nap')->assertOk()->assertJsonPath('data.0.brand', 'Napa');
    $this->getJson('/dashboard/rx-api/drugs?q=statin')->assertJsonFragment(['generic' => 'Atorvastatin']);
    $this->getJson('/dashboard/rx-api/terms?type=investigation&q=blood')->assertOk()->assertJsonPath('data.0', 'Complete Blood Count');

    $this->postJson('/dashboard/rx-api/safety-check', [
        'medicines' => [['name' => 'Tab. Moxacil 500 mg', 'generic' => 'Amoxicillin']],
        'allergies' => [['text' => 'Penicillin']],
    ])->assertOk()->assertJsonCount(1, 'data');

    $this->postJson('/dashboard/rx-api/safety-check', [
        'medicines' => [['name' => 'Tab. Napa 500 mg', 'generic' => 'Paracetamol']],
        'allergies' => [['text' => 'Penicillin']],
    ])->assertOk()->assertJsonCount(0, 'data');
});

it('stores presets, layout and print settings with validation and templates', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);

    $settings = $this->getJson('/dashboard/rx-api/settings')->assertOk()->json('data');
    expect($settings['layout']['sections'])->toHaveCount(8)->and($settings['print']['paper'])->toBe('A4');

    $settings['layout']['leftWidth'] = 35;
    $this->putJson('/dashboard/rx-api/settings/layout', $settings['layout'])->assertOk()->assertJsonPath('data.layout.leftWidth', 35);

    $settings['layout']['leftWidth'] = 99;
    $this->putJson('/dashboard/rx-api/settings/layout', $settings['layout'])->assertUnprocessable();

    $settings['print']['paper'] = 'A5';
    $this->putJson('/dashboard/rx-api/settings/print', $settings['print'])->assertOk()->assertJsonPath('data.print.paper', 'A5');

    $settings['presets']['complaints'] = ['Cough'];
    $this->putJson('/dashboard/rx-api/settings/presets', $settings['presets'])->assertOk()->assertJsonPath('data.presets.complaints.0', 'Cough');

    $this->postJson('/dashboard/rx-api/templates', ['name' => 'Fever', 'content' => rxContent()])->assertCreated();
    $this->getJson('/dashboard/rx-api/templates')->assertJsonPath('data.0.name', 'Fever');
});

it('renders the prescription pages and keeps assistants out', function (): void {
    [$user, , $chamber] = rxDoctor();
    $appointment = Appointment::factory()->create(['chamber_id' => $chamber->id, 'date' => CarbonImmutable::now()->toDateString()]);

    $this->actingAs($user)->get('/dashboard/prescriptions')->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard/Prescriptions/Index')->has('overview')->has('prescriptions.data'));

    $this->actingAs($user)->get("/dashboard/prescriptions/write?appointment={$appointment->id}")->assertRedirect();
    $draft = Prescription::query()->firstOrFail();

    $this->actingAs($user)->get("/dashboard/prescriptions/write/{$draft->id}")->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard/Prescriptions/Write')->where('document.id', $draft->id)->has('settings.layout')->has('doctor.name'));

    foreach (['Layout' => 'layout', 'PrintLayout' => 'print-layout', 'Presets' => 'presets'] as $component => $path) {
        $this->actingAs($user)->get("/dashboard/prescriptions/{$path}")->assertInertia(fn (Assert $page) => $page->component("Dashboard/Prescriptions/{$component}")->has('settings'));
    }

    $assistant = User::factory()->role(UserRole::Assistant)->create();
    $this->actingAs($assistant)->get('/dashboard/prescriptions')->assertForbidden();
});

it('exposes the same endpoints on the versioned api', function (): void {
    [$user] = rxDoctor();

    $this->actingAs($user, 'sanctum');
    $patient = $this->postJson('/api/v1/doctor/rx/patients', ['name' => 'Api Patient', 'gender' => 'female'])->assertCreated()->json('data');
    $this->postJson('/api/v1/doctor/rx/prescriptions', ['patient_id' => $patient['id']])->assertCreated();
    $this->getJson('/api/v1/doctor/rx/prescriptions')->assertOk()->assertJsonPath('meta.total', 1);
});
