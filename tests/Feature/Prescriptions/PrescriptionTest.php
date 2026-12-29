<?php

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Prescriptions\Models\Catalog\Investigation;
use App\Modules\Prescriptions\Models\DoctorPatient;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Models\Patient;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\RxTemplate;
use App\Modules\Prescriptions\Support\RxDefaults;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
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

function savedRxWithAllergies($test, array $patient, array $allergies): array
{
    $draft = $test->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $patient['id']])->assertCreated()->json('data');
    $content = rxContent(['history' => [...RxDefaults::content()['history'], 'allergies' => $allergies]]);
    $test->putJson("/dashboard/rx-api/prescriptions/{$draft['id']}", draftPayload($draft, $content))->assertOk();

    return $test->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/finalize")->assertOk()->json('data');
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

    Investigation::query()->create(['en' => 'Complete Blood Count', 'is_sanitized' => true]);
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

it('keeps the extended patient profile and seeds new prescriptions from it', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);
    $this->travelTo(CarbonImmutable::parse('2026-11-22'));

    $patient = $this->postJson('/dashboard/rx-api/patients', [
        'name' => 'Rahela Khatun', 'gender' => 'female', 'phone' => '01711223344',
        'date_of_birth' => '1981-08-10', 'weight' => '62', 'height' => '158', 'blood_group' => 'B+',
        'allergies' => ['Penicillin', ' Penicillin ', 'Dust', ''], 'conditions' => ['Diabetes'],
        'email' => 'rahela@example.com', 'city' => 'Mymensingh', 'address' => '51 Charpara',
        'guardian_name' => 'Karim', 'guardian_phone' => '01700112233', 'notes' => 'Prefers morning visits',
    ])->assertCreated()
        ->assertJsonPath('data.age', '45y 3m')
        ->assertJsonPath('data.date_of_birth', '1981-08-10')
        ->assertJsonPath('data.allergies', ['Penicillin', 'Dust'])
        ->assertJsonPath('data.height', '158')
        ->json('data');

    expect(DoctorPatient::query()->where('patient_id', $patient['id'])->value('guardian_phone'))->toBe('01700112233');

    $draft = $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $patient['id']])->assertCreated()->json('data');

    expect($draft['content']['history']['allergies'])->toBe([['text' => 'Penicillin', 'note' => '', 'severity' => ''], ['text' => 'Dust', 'note' => '', 'severity' => '']])
        ->and($draft['content']['history']['conditions'])->toBe([['text' => 'Diabetes', 'note' => '', 'kind' => 'past', 'duration' => '']])
        ->and($draft['content']['vitals']['weight'])->toBe('62')
        ->and($draft['content']['vitals']['height'])->toBe('158');

    $this->travelTo(CarbonImmutable::parse('2027-02-10'));
    $this->putJson("/dashboard/rx-api/patients/{$patient['id']}", ['name' => 'Rahela Khatun', 'gender' => 'female', 'date_of_birth' => '1981-08-10'])
        ->assertOk()->assertJsonPath('data.age', '45y 6m')->assertJsonPath('data.allergies', []);

    $this->postJson('/dashboard/rx-api/patients', ['name' => 'Bad', 'gender' => 'male', 'date_of_birth' => '2999-01-01', 'email' => 'nope', 'height' => '5ft 6in'])
        ->assertUnprocessable()->assertJsonValidationErrors(['date_of_birth', 'email', 'height']);
});

it('edits a patient in place and never touches another doctor\'s patient', function (): void {
    [$user] = rxDoctor();
    [$other] = rxDoctor();

    $this->actingAs($other);
    $foreign = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Foreign', 'gender' => 'male'])->json('data');

    $this->actingAs($user);
    $patient = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Rahela Khatun', 'gender' => 'female', 'phone' => '01711223344'])->json('data');

    $this->putJson("/dashboard/rx-api/patients/{$patient['id']}", ['name' => 'Rahela K. Begum', 'gender' => 'female', 'phone' => '+880 1711-223355', 'age' => '46y', 'weight' => '62', 'blood_group' => 'B+'])
        ->assertOk()
        ->assertJsonPath('data.id', $patient['id'])
        ->assertJsonPath('data.code', $patient['code'])
        ->assertJsonPath('data.name', 'Rahela K. Begum')
        ->assertJsonPath('data.phone', '01711223355')
        ->assertJsonPath('data.age', '46y');

    expect(Patient::query()->count())->toBe(2)
        ->and(Patient::query()->find($patient['id'])->blood_group)->toBe('B+');

    $this->putJson("/dashboard/rx-api/patients/{$patient['id']}", ['name' => '', 'gender' => 'female'])->assertUnprocessable();
    $this->putJson("/dashboard/rx-api/patients/{$foreign['id']}", ['name' => 'Hijacked', 'gender' => 'male'])->assertNotFound();
    expect(Patient::query()->find($foreign['id'])->name)->toBe('Foreign');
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
    $this->getJson("/dashboard/rx-api/prescriptions?search={$a['code']}")->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $draftA['id']);
    $this->getJson('/dashboard/rx-api/prescriptions?search=Foreign')->assertJsonPath('meta.total', 0);
    $this->getJson('/dashboard/rx-api/prescriptions/overview')->assertJsonPath('data.drafts', 1)->assertJsonPath('data.finalized_today', 1);

    $this->getJson("/dashboard/rx-api/prescriptions/{$foreign['id']}")->assertNotFound();
    $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $foreignPatient['id']])->assertNotFound();
    expect($draftA['id'])->not->toBe($foreign['id']);
});

it('filters the prescription page by chamber together with the other filters', function (): void {
    [$user, $doctor, $main] = rxDoctor();
    $branch = Chamber::factory()->create(['doctor_id' => $doctor->id]);
    $this->actingAs($user);

    $start = function (string $name, Chamber $chamber): int {
        $patient = $this->postJson('/dashboard/rx-api/patients', ['name' => $name, 'gender' => 'male'])->json('data');

        return $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $patient['id'], 'chamber_id' => $chamber->id])->json('data.id');
    };
    $start('Alpha One', $main);
    $alphaInBranch = $start('Alpha Two', $branch);
    $betaInBranch = $start('Beta Three', $branch);

    $this->get('/dashboard/prescriptions')->assertInertia(fn (Assert $page) => $page
        ->has('chambers', 2)->where('filters.chamber_id', null)->has('prescriptions.data', 3));
    $this->get("/dashboard/prescriptions?chamber={$branch->id}")->assertInertia(fn (Assert $page) => $page
        ->where('filters.chamber_id', $branch->id)
        ->has('prescriptions.data', 2)
        ->where('prescriptions.data.0.id', $betaInBranch)
        ->where('prescriptions.data.1.id', $alphaInBranch));
    $this->get("/dashboard/prescriptions?q=alpha&chamber={$branch->id}")->assertInertia(fn (Assert $page) => $page
        ->has('prescriptions.data', 1)->where('prescriptions.data.0.id', $alphaInBranch));
});

it('gives each listed prescription the id of a patient whose page opens', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);
    $patient = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Alpha One', 'gender' => 'male'])->json('data');
    $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $patient['id']]);

    $this->get('/dashboard/prescriptions')->assertInertia(fn (Assert $page) => $page
        ->where('prescriptions.data.0.patient.id', $patient['id']));
    $this->get("/dashboard/prescriptions/patients/{$patient['id']}")->assertOk();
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
    expect($settings['layout']['sections'])->toHaveCount(10)->and($settings['print']['paper'])->toBe('A4');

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

it('returns blank template fields as strings, never null', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);

    $content = rxContent([
        'complaints' => [['text' => 'Cough', 'duration' => '', 'note' => '']],
        'medicines' => [['name' => 'Tab. Napa 500 mg', 'generic' => '', 'note' => '', 'steps' => [['frequency' => '', 'instruction' => 'After meal', 'duration' => '']]]],
        'specialNote' => '',
    ]);

    $this->postJson('/dashboard/rx-api/templates', ['name' => 'Cough', 'content' => $content])->assertCreated();

    $saved = $this->getJson('/dashboard/rx-api/templates')->assertOk()->json('data.0.content');

    expect($saved['specialNote'])->toBe('')
        ->and($saved['complaints'][0]['duration'])->toBe('')
        ->and($saved['medicines'][0]['note'])->toBe('')
        ->and($saved['medicines'][0]['steps'][0]['frequency'])->toBe('')
        ->and($saved['followUp']['note'])->toBe('');
});

it('stores templates with an optional group and trims the values', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);

    $this->postJson('/dashboard/rx-api/templates', ['name' => '  Fever - adult ', 'group' => ' Medicine ', 'content' => rxContent()])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Fever - adult')
        ->assertJsonPath('data.group', 'Medicine');

    $this->postJson('/dashboard/rx-api/templates', ['name' => 'Cough', 'group' => '   ', 'content' => rxContent()])
        ->assertCreated()
        ->assertJsonPath('data.group', null);

    $this->postJson('/dashboard/rx-api/templates', ['name' => 'Rash', 'content' => rxContent()])->assertCreated()->assertJsonPath('data.group', null);
    $this->postJson('/dashboard/rx-api/templates', ['name' => 'Long', 'group' => str_repeat('g', 61), 'content' => rxContent()])->assertJsonValidationErrors('group');

    $templates = $this->getJson('/dashboard/rx-api/templates')->json('data');
    expect(collect($templates)->pluck('group', 'name')->all())->toBe(['Cough' => null, 'Fever - adult' => 'Medicine', 'Rash' => null]);
});

it('renders the prescription pages and keeps assistants out', function (): void {
    [$user, , $chamber] = rxDoctor();
    $appointment = Appointment::factory()->create(['chamber_id' => $chamber->id, 'date' => CarbonImmutable::now()->toDateString()]);

    $this->actingAs($user)->get('/dashboard/prescriptions')->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard/Prescriptions/Index')->has('overview')->has('prescriptions.data'));

    $this->actingAs($user)->get("/dashboard/prescriptions/write?appointment={$appointment->id}")->assertRedirect('/dashboard/prescriptions/write');
    $draft = Prescription::query()->firstOrFail();

    $this->actingAs($user)->get('/dashboard/prescriptions/write')->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard/Prescriptions/Write')->where('document.id', $draft->id)->has('settings.layout')->has('doctor.name'));

    foreach (['Layout' => 'layout', 'PrintLayout' => 'print-layout', 'Presets' => 'presets'] as $component => $path) {
        $this->actingAs($user)->get("/dashboard/prescriptions/{$path}")->assertInertia(fn (Assert $page) => $page->component("Dashboard/Prescriptions/{$component}")->has('settings'));
    }

    $assistant = User::factory()->role(UserRole::Assistant)->create();
    $this->actingAs($assistant)->get('/dashboard/prescriptions')->assertForbidden();
});

it('renames, regroups and deletes only the doctor\'s own templates', function (): void {
    [$user] = rxDoctor();
    [, $otherDoctor] = rxDoctor();
    $this->actingAs($user);

    $id = $this->postJson('/dashboard/rx-api/templates', ['name' => 'Fever', 'group' => 'Medicine', 'content' => rxContent()])->json('data.id');
    $foreign = RxTemplate::query()->create(['doctor_id' => $otherDoctor->id, 'name' => 'Theirs', 'content' => rxContent()]);

    $this->putJson("/dashboard/rx-api/templates/{$id}", ['name' => ' Fever - child ', 'group' => ' Paediatrics '])
        ->assertOk()
        ->assertJsonPath('data.name', 'Fever - child')
        ->assertJsonPath('data.group', 'Paediatrics');
    $this->putJson("/dashboard/rx-api/templates/{$id}", ['name' => 'Fever', 'group' => ''])->assertOk()->assertJsonPath('data.group', null);
    $this->putJson("/dashboard/rx-api/templates/{$id}", ['name' => ''])->assertJsonValidationErrors('name');

    $this->putJson("/dashboard/rx-api/templates/{$foreign->id}", ['name' => 'Hijack'])->assertNotFound();
    $this->deleteJson("/dashboard/rx-api/templates/{$foreign->id}")->assertNotFound();
    expect($foreign->refresh()->name)->toBe('Theirs');

    $this->get('/dashboard/prescriptions/templates')->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard/Prescriptions/Templates')->has('templates', 1)->where('templates.0.name', 'Fever'));

    $this->get('/dashboard/prescriptions/templates/new')->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard/Prescriptions/Write')->where('templateMode', true)->where('document', null)->has('templates', 1)->has('settings.layout'));

    $this->deleteJson("/dashboard/rx-api/templates/{$id}")->assertNoContent();
    expect(RxTemplate::query()->whereKey($id)->exists())->toBeFalse();
});

it('keeps the write url clean and remembers the draft that is open', function (): void {
    [$user, , $chamber] = rxDoctor();
    $this->actingAs($user);
    $appointment = Appointment::factory()->create(['chamber_id' => $chamber->id, 'date' => CarbonImmutable::now()->toDateString()]);

    $this->get('/dashboard/prescriptions/write')->assertInertia(fn (Assert $page) => $page->where('document', null));

    $this->get("/dashboard/prescriptions/write?appointment={$appointment->id}")->assertRedirect('/dashboard/prescriptions/write');
    $draft = Prescription::query()->firstOrFail();
    $this->get('/dashboard/prescriptions/write')->assertInertia(fn (Assert $page) => $page->where('document.id', $draft->id));

    $this->get('/dashboard/prescriptions/write?new=1')->assertRedirect('/dashboard/prescriptions/write');
    $this->get('/dashboard/prescriptions/write')->assertInertia(fn (Assert $page) => $page->where('document', null));

    $this->get("/dashboard/prescriptions/write/{$draft->id}")->assertRedirect('/dashboard/prescriptions/write');
    $this->get('/dashboard/prescriptions/write')->assertInertia(fn (Assert $page) => $page->where('document.id', $draft->id));

    $draft->delete();
    $this->get('/dashboard/prescriptions/write')->assertInertia(fn (Assert $page) => $page->where('document', null));
    $this->get('/dashboard/prescriptions/write/999999')->assertNotFound();
});

it('exposes the same endpoints on the versioned api', function (): void {
    [$user] = rxDoctor();

    $this->actingAs($user, 'sanctum');
    $patient = $this->postJson('/api/v1/doctor/rx/patients', ['name' => 'Api Patient', 'gender' => 'female'])->assertCreated()->json('data');
    $this->postJson('/api/v1/doctor/rx/prescriptions', ['patient_id' => $patient['id']])->assertCreated();
    $this->getJson('/api/v1/doctor/rx/prescriptions')->assertOk()->assertJsonPath('meta.total', 1);
});

function rxLayout(array $titles = [], array $flags = ['search' => true, 'duration' => false, 'note' => true]): array
{
    $layout = RxDefaults::settings()['layout'];

    foreach (array_values($titles) as $index => $title) {
        $layout['sections'][] = ['key' => sprintf('custom_%04d', $index + 1), 'title' => $title, 'visible' => true, 'column' => 'right', 'print' => true, 'custom' => $flags];
    }

    return $layout;
}

function rxWrite($test, int $patientId, array $custom): array
{
    $draft = $test->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $patientId])->assertCreated()->json('data');
    $test->putJson("/dashboard/rx-api/prescriptions/{$draft['id']}", draftPayload($draft, rxContent(['custom' => $custom])))->assertOk();

    return $test->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/finalize")->assertOk()->json('data');
}

it('saves layouts with custom sections and per section print flags', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);

    $layout = rxLayout(['Allergy notes', 'Diet plan']);
    $layout['sections'][0]['print'] = false;

    $saved = $this->putJson('/dashboard/rx-api/settings/layout', $layout)->assertOk()->json('data.layout.sections');
    expect($saved)->toHaveCount(12)
        ->and($saved[0]['print'])->toBeFalse()
        ->and($saved[1])->not->toHaveKey('print')
        ->and($saved[10]['custom'])->toBe(['search' => true, 'duration' => false, 'note' => true])
        ->and($saved[11]['title'])->toBe('Diet plan');

    $this->getJson('/dashboard/rx-api/settings')->assertJsonPath('data.layout.sections.11.key', 'custom_0002');
    $this->putJson('/dashboard/rx-api/settings/layout', rxLayout(array_map(fn (int $i): string => "Section {$i}", range(1, 30))))->assertOk();
});

it('saves medicine display options and rejects them on other sections', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);

    $options = [
        'bullet' => 'none',
        'showGeneric' => true,
        'showForm' => false,
        'generic' => ['size' => 8.5, 'bold' => true, 'italic' => false, 'underline' => false, 'color' => '#336699'],
    ];

    $layout = rxLayout();
    $index = array_search('medicines', array_column($layout['sections'], 'key'), true);
    $layout['sections'][$index]['medicine'] = $options;

    $saved = $this->putJson('/dashboard/rx-api/settings/layout', $layout)->assertOk()->json('data.layout.sections');
    expect($saved[$index]['medicine'])->toBe($options);

    $layout['sections'][0]['medicine'] = $options;
    $this->putJson('/dashboard/rx-api/settings/layout', $layout)->assertUnprocessable()->assertJsonValidationErrors('sections.0.medicine');

    $layout['sections'][0]['medicine'] = null;
    $layout['sections'][$index]['medicine']['bullet'] = 'star';
    $this->putJson('/dashboard/rx-api/settings/layout', $layout)->assertUnprocessable()->assertJsonValidationErrors('sections.'.$index.'.medicine.bullet');
});

it('saves patient field sizes, gap, labels, spacing and gender format', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);

    $print = $this->getJson('/dashboard/rx-api/settings')->assertOk()->json('data.print');
    $print['patientFields'] = ['name', 'age', 'gender', 'date'];
    $print['patientLabels'] = ['gender' => 'Sex'];
    $print['patientSizes'] = ['name' => 2.5, 'age' => 1.2];
    $print['patientGap'] = 0.3;
    $print['patientSpaceTop'] = 0.25;
    $print['patientSpaceBottom'] = 0.5;
    $print['patientSpacing'] = ['name' => ['margin' => ['top' => 0.1, 'right' => 0, 'bottom' => 0, 'left' => 0.05], 'padding' => ['top' => 0, 'right' => 0.1, 'bottom' => 0, 'left' => 0]]];
    $print['patientSamples'] = ['name' => 'Test Patient'];
    $print['genderFormat'] = 'short';

    $saved = $this->putJson('/dashboard/rx-api/settings/print', $print)->assertOk()->json('data.print');
    expect($saved['patientFields'])->toBe(['name', 'age', 'gender', 'date'])
        ->and($saved['patientSizes']['name'])->toEqual(2.5)
        ->and($saved['patientGap'])->toEqual(0.3)
        ->and($saved['patientSpaceBottom'])->toEqual(0.5)
        ->and($saved['patientLabels'])->toBe(['gender' => 'Sex'])
        ->and($saved['genderFormat'])->toBe('short')
        ->and($saved['patientSpacing']['name']['margin']['left'])->toEqual(0.05);

    $print['patientSizes'] = ['name' => 20];
    $this->putJson('/dashboard/rx-api/settings/print', $print)->assertUnprocessable()->assertJsonValidationErrors('patientSizes.name');

    $print['patientSizes'] = [];
    $print['genderFormat'] = 'tiny';
    $this->putJson('/dashboard/rx-api/settings/print', $print)->assertUnprocessable()->assertJsonValidationErrors('genderFormat');
});

it('rejects duplicate custom section names ignoring case and spacing', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);

    $this->putJson('/dashboard/rx-api/settings/layout', rxLayout(['Diet plan', '  diet PLAN ']))
        ->assertUnprocessable()
        ->assertJsonPath('errors', ['sections.11.title' => ['A section named “diet PLAN” already exists.']]);

    $this->putJson('/dashboard/rx-api/settings/layout', rxLayout(['ÉCOLE', 'école']))
        ->assertJsonValidationErrors(['sections.11.title']);

    $this->putJson('/dashboard/rx-api/settings/layout', rxLayout(['  chief complaints ']))
        ->assertUnprocessable()
        ->assertJsonPath('errors', ['sections.10.title' => ['A section named “chief complaints” already exists.']]);

    $renamed = rxLayout(['Notes']);
    $renamed['sections'][0]['title'] = 'Notes';
    $this->putJson('/dashboard/rx-api/settings/layout', $renamed)->assertJsonValidationErrors(['sections.10.title']);

    $this->putJson('/dashboard/rx-api/settings/layout', rxLayout(['Diet plan']))->assertOk();

    [$other] = rxDoctor();
    $this->actingAs($other)->putJson('/dashboard/rx-api/settings/layout', rxLayout(['Diet plan']))->assertOk();
});

it('rejects malformed layouts around custom sections', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);
    $put = fn (array $layout) => $this->putJson('/dashboard/rx-api/settings/layout', $layout);

    $missing = rxLayout(['Notes']);
    array_splice($missing['sections'], 3, 1);
    $put($missing)->assertUnprocessable()->assertJsonValidationErrors('sections');

    $dropped = rxLayout();
    array_pop($dropped['sections']);
    $put($dropped)->assertUnprocessable();

    $bare = rxLayout(['Notes']);
    unset($bare['sections'][10]['custom']);
    $put($bare)->assertJsonValidationErrors('sections.10.custom');

    $partial = rxLayout(['Notes']);
    unset($partial['sections'][10]['custom']['note']);
    $put($partial)->assertJsonValidationErrors('sections.10.custom.note');

    $builtIn = rxLayout();
    $builtIn['sections'][0]['custom'] = ['search' => true, 'duration' => true, 'note' => true];
    $put($builtIn)->assertJsonValidationErrors('sections.0.custom');

    foreach (['custom_abc', 'custom_ABCD', 'custom_'.str_repeat('a', 17), 'other_1234', 'custom-1234'] as $key) {
        $bad = rxLayout(['Notes']);
        $bad['sections'][10]['key'] = $key;
        $put($bad)->assertJsonValidationErrors('sections.10.key');
    }

    $twice = rxLayout(['Notes', 'Other']);
    $twice['sections'][11]['key'] = 'custom_0001';
    $put($twice)->assertJsonValidationErrors('sections.11.key');

    $long = rxLayout([str_repeat('t', 61)]);
    $put($long)->assertJsonValidationErrors('sections.10.title');

    $badPrint = rxLayout();
    $badPrint['sections'][0]['print'] = 'maybe';
    $put($badPrint)->assertJsonValidationErrors('sections.0.print');

    $put(rxLayout(array_map(fn (int $i): string => "Section {$i}", range(1, 31))))->assertUnprocessable()->assertJsonValidationErrors('sections');
});

it('accepts, normalizes and rejects custom section content', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);
    $patient = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Custom', 'gender' => 'male'])->json('data');
    $draft = $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $patient['id']])->json('data');
    $url = "/dashboard/rx-api/prescriptions/{$draft['id']}";

    expect(RxDefaults::content())->toHaveKey('custom', [])->and($draft['content'])->toHaveKey('custom');
    expect(json_encode($draft['content']['custom']))->toBe('[]');
    expect($this->get($url)->getContent())->toContain('"custom":{}');

    $custom = ['custom_0001' => [['text' => 'Low salt'], ['text' => 'Walk', 'duration' => null, 'note' => 'Daily']]];
    $saved = $this->putJson($url, draftPayload($draft, rxContent(['custom' => $custom])))->assertOk()->json('data');
    expect($saved['content']['custom'])->toEqual(['custom_0001' => [
        ['text' => 'Low salt', 'duration' => '', 'note' => ''],
        ['text' => 'Walk', 'duration' => '', 'note' => 'Daily'],
    ]]);

    $content = rxContent();
    unset($content['custom']);
    $cleared = $this->putJson($url, draftPayload($saved, $content))->assertOk()->json('data');
    expect($cleared['content']['custom'])->toBe([]);

    $nulled = $this->putJson($url, draftPayload($cleared, rxContent(['custom' => null])))->assertOk()->json('data');
    expect($nulled['content']['custom'])->toBe([]);

    $item = fn (array $fields): array => ['custom' => ['custom_0001' => [['text' => 'a', ...$fields]]]];
    $rejects = [
        ['content.custom', ['custom' => 'nope']],
        ['content.custom', ['custom' => [[['text' => 'List keyed']]]]],
        ['content.custom', ['custom' => ['Custom_0001' => []]]],
        ['content.custom', ['custom' => ['custom_abc' => []]]],
        ['content.custom.custom_0001.0.text', ['custom' => ['custom_0001' => [['text' => '']]]]],
        ['content.custom.custom_0001.0.text', ['custom' => ['custom_0001' => [['text' => str_repeat('x', 2001)]]]]],
        ['content.custom.custom_0001.0.duration', $item(['duration' => str_repeat('x', 61)])],
        ['content.custom.custom_0001.0.note', $item(['note' => str_repeat('x', 201)])],
        ['content.custom.custom_0001', ['custom' => ['custom_0001' => array_fill(0, 51, ['text' => 'a'])]]],
    ];

    foreach ($rejects as [$field, $override]) {
        $this->putJson($url, draftPayload($nulled, rxContent($override)))->assertUnprocessable()->assertJsonValidationErrors($field);
    }

    $edge = ['custom' => ['custom_0001' => array_fill(0, 50, ['text' => str_repeat('x', 200), 'duration' => str_repeat('d', 60), 'note' => str_repeat('n', 200)])]];
    $this->putJson($url, draftPayload($nulled, rxContent($edge)))->assertOk();
});

it('keeps custom content in templates, finalized prescriptions and amendments', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);
    $patient = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Keep', 'gender' => 'male'])->json('data');
    $custom = ['custom_0001' => [['text' => 'Low salt', 'duration' => '2 weeks', 'note' => 'Strict']]];

    $template = $this->postJson('/dashboard/rx-api/templates', ['name' => 'With custom', 'content' => rxContent(['custom' => $custom])])->assertCreated()->json('data');
    expect($template['content']['custom'])->toEqual($custom);

    $plain = rxContent();
    unset($plain['custom']);
    $this->postJson('/dashboard/rx-api/templates', ['name' => 'Plain', 'content' => $plain])->assertCreated();
    $this->postJson('/dashboard/rx-api/templates', ['name' => 'Bad', 'content' => rxContent(['custom' => ['wrong' => []]])])->assertJsonValidationErrors('content.custom');
    $this->getJson('/dashboard/rx-api/templates')->assertJsonPath('data.1.content.custom.custom_0001.0.text', 'Low salt');

    $final = rxWrite($this, $patient['id'], $custom);
    expect($final['content']['custom'])->toEqual($custom);

    $amended = $this->postJson("/dashboard/rx-api/prescriptions/{$final['id']}/amend", ['reason' => 'Fix'])->assertCreated()->json('data');
    expect($amended['content']['custom'])->toEqual($custom);

    $legacy = RxTemplate::query()->create(['doctor_id' => Doctor::query()->where('user_id', $user->id)->value('id'), 'name' => 'Legacy', 'content' => collect(RxDefaults::content())->except('custom')->all()]);
    $this->getJson('/dashboard/rx-api/templates')->assertOk()->assertJsonFragment(['id' => $legacy->id]);
});

it('suggests the most used custom entries of the doctor only', function (): void {
    [$user] = rxDoctor();
    [$other] = rxDoctor();
    $this->actingAs($other);
    $foreignPatient = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Foreign', 'gender' => 'male'])->json('data');
    rxWrite($this, $foreignPatient['id'], ['custom_0001' => [['text' => 'Foreign only']]]);

    $this->actingAs($user);
    $patient = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Mine', 'gender' => 'male'])->json('data');
    rxWrite($this, $patient['id'], ['custom_0001' => [['text' => 'low salt', 'duration' => '1 week', 'note' => 'old']], 'custom_0002' => [['text' => 'Other section']]]);
    rxWrite($this, $patient['id'], ['custom_0001' => [['text' => 'Walk', 'duration' => '30 min'], ['text' => 'Avoid Sugar']]]);
    $voidable = rxWrite($this, $patient['id'], ['custom_0001' => [['text' => 'Voided entry'], ['text' => 'Voided entry'], ['text' => 'Voided entry']]]);
    $this->postJson("/dashboard/rx-api/prescriptions/{$voidable['id']}/void", ['reason' => 'Mistake'])->assertOk();
    rxWrite($this, $patient['id'], ['custom_0001' => [['text' => '  Low Salt ', 'duration' => '2 weeks', 'note' => 'new'], ['text' => 'LOW SALT'], ['text' => 'Walk', 'duration' => '45 min']]]);

    $rows = $this->getJson('/dashboard/rx-api/custom-suggestions?section=custom_0001')->assertOk()->json('data');
    expect($rows)->toBe([
        ['text' => 'Low Salt', 'duration' => '2 weeks', 'note' => 'new', 'uses' => 3],
        ['text' => 'Walk', 'duration' => '45 min', 'note' => '', 'uses' => 2],
        ['text' => 'Avoid Sugar', 'duration' => '', 'note' => '', 'uses' => 1],
    ]);

    $this->getJson('/dashboard/rx-api/custom-suggestions?section=custom_0001&q=SALT')->assertJsonPath('data.0.text', 'Low Salt')->assertJsonCount(1, 'data');
    $this->getJson('/dashboard/rx-api/custom-suggestions?section=custom_0001&q=%20l%20')->assertJsonCount(2, 'data');
    $this->getJson('/dashboard/rx-api/custom-suggestions?section=custom_0001&q=zzz')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/dashboard/rx-api/custom-suggestions?section=custom_0002')->assertJsonPath('data.0.text', 'Other section');
    $this->getJson('/dashboard/rx-api/custom-suggestions?section=custom_0009')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/dashboard/rx-api/custom-suggestions')->assertUnprocessable()->assertJsonValidationErrors('section');
    $this->getJson('/dashboard/rx-api/custom-suggestions?section=complaints')->assertUnprocessable()->assertJsonValidationErrors('section');
    $this->getJson('/dashboard/rx-api/custom-suggestions?section=custom_ABCD')->assertUnprocessable();
});

it('caps suggestions at ten and breaks ties by recency then text', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);
    $patient = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Many', 'gender' => 'male'])->json('data');

    rxWrite($this, $patient['id'], ['custom_0001' => array_map(fn (int $i): array => ['text' => sprintf('Item %02d', $i)], range(1, 12))]);
    rxWrite($this, $patient['id'], ['custom_0001' => [['text' => 'Item 12']]]);

    $rows = $this->getJson('/dashboard/rx-api/custom-suggestions?section=custom_0001')->assertOk()->assertJsonCount(10, 'data')->json('data');
    expect($rows[0])->toBe(['text' => 'Item 12', 'duration' => '', 'note' => '', 'uses' => 2])
        ->and(array_column($rows, 'text'))->toBe(['Item 12', 'Item 01', 'Item 02', 'Item 03', 'Item 04', 'Item 05', 'Item 06', 'Item 07', 'Item 08', 'Item 09']);

    $this->getJson('/dashboard/rx-api/custom-suggestions?section=custom_0001&q=item 1')->assertJsonCount(3, 'data');
});

it('exposes custom suggestions on the versioned api', function (): void {
    [$user] = rxDoctor();

    $this->actingAs($user, 'sanctum');
    $this->getJson('/api/v1/doctor/rx/custom-suggestions?section=custom_0001')->assertOk()->assertJsonCount(0, 'data');
});

it('lists unique patients with the most recently seen first and isolates doctors', function (): void {
    [$user, $doctor] = rxDoctor();
    [, $other] = rxDoctor();
    $this->actingAs($user);

    $patient = fn (string $name, ?string $phone, ?int $doctorId = null, string $at = '2026-10-01 09:00:00') => sharedPatient($doctorId ?? $doctor->id, [
        'code' => 'PT-'.Str::random(6), 'name' => $name, 'phone' => $phone, 'gender' => 'female', 'created_at' => $at,
    ]);
    $rx = fn (Patient $owner, string $date, string $at, string $status = 'finalized') => Prescription::query()->create([
        'doctor_id' => $doctor->id, 'patient_id' => $owner->id, 'status' => $status, 'date' => $date,
        'content' => [], 'created_at' => $at, 'updated_at' => $at,
    ]);

    $rahela = $patient('Rahela Khatun', '01711223344');
    $rahelaAgain = $patient('rahela khatun ', '01711223344');
    $karim = $patient('Karim Uddin', '01811223344');
    // Registered on 14 Nov, but the only prescription is voided, so he ranks by registration time with 0 visits.
    $son = $patient('Rafi Khatun', '01711223344', null, '2026-11-14 09:00:00');
    $patient('Other Doctor Patient', '01911223344', $other->id);

    $rx($rahela, '2026-11-01', '2026-11-01 10:00:00');
    $rx($rahelaAgain, '2026-11-12', '2026-11-12 10:00:00');
    $rx($karim, '2026-11-13', '2026-11-13 10:00:00');
    $rx($son, '2026-11-14', '2026-11-14 10:00:00', 'voided');

    $this->get('/dashboard/prescriptions/patients')->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard/Prescriptions/Patients')
        ->where('patients.meta.total', 3)
        ->where('patients.data.0.name', 'Rafi Khatun')
        ->where('patients.data.0.visits', 0)
        ->where('patients.data.1.name', 'Karim Uddin')
        ->where('patients.data.2.id', $rahela->id)
        ->where('patients.data.2.visits', 2)
        ->where('patients.data.2.last_visit', '2026-11-12'));

    $this->get('/dashboard/prescriptions/patients?search=karim')->assertInertia(fn (Assert $page) => $page
        ->where('patients.meta.total', 1)->where('patients.data.0.name', 'Karim Uddin'));
});

it('stores all seven past history sections and starts new drafts with every section', function (): void {
    [$user, , $chamber] = rxDoctor();
    $appointment = Appointment::factory()->create(['chamber_id' => $chamber->id, 'patient_name' => 'Karim', 'patient_phone' => '01711000111']);
    $this->actingAs($user);

    $draft = $this->postJson('/dashboard/rx-api/prescriptions', ['appointment_id' => $appointment->id])->assertCreated()->json('data');
    $keys = ['conditions', 'medications', 'investigations', 'family', 'lifestyle', 'surgeries', 'allergies'];

    expect(array_keys($draft['content']['history']))->toEqualCanonicalizing($keys);

    $history = [
        'conditions' => [['text' => 'Hypertension', 'note' => '']],
        'medications' => [['text' => 'Tab. Napa 500 mg', 'note' => '1+0+1']],
        'investigations' => [['text' => 'HbA1c', 'note' => '7.2']],
        'family' => [['text' => 'Diabetes', 'note' => 'father']],
        'lifestyle' => [['text' => 'Smoker', 'note' => '']],
        'surgeries' => [['text' => 'Appendicectomy', 'note' => '2015']],
        'allergies' => [['text' => 'Penicillin', 'note' => 'rash']],
    ];

    $saved = $this->putJson("/dashboard/rx-api/prescriptions/{$draft['id']}", draftPayload($draft, rxContent(['history' => $history])))->assertOk()->json('data');

    expect($saved['content']['history']['investigations'][0]['text'])->toBe('HbA1c')
        ->and($saved['content']['history']['lifestyle'][0]['text'])->toBe('Smoker')
        ->and($saved['content']['history']['allergies'][0]['note'])->toBe('rash');
});

it('keeps a saved prescription editable and saves it again with the same number', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);
    $patient = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Edit Again', 'gender' => 'male'])->json('data');
    $draft = $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $patient['id']])->json('data');
    $this->putJson("/dashboard/rx-api/prescriptions/{$draft['id']}", draftPayload($draft, rxContent()))->assertOk();
    $final = $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/finalize")->assertOk()->json('data');

    $changed = rxContent(['advices' => ['Drink water']]);
    $edited = $this->putJson("/dashboard/rx-api/prescriptions/{$draft['id']}", draftPayload($final, $changed))->assertOk()->json('data');
    expect($edited['status'])->toBe('finalized')->and($edited['content']['advices'])->toBe(['Drink water']);

    $again = $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/finalize")->assertOk()->json('data');
    expect($again['number'])->toBe($final['number'])->and($again['status'])->toBe('finalized');

    $this->putJson("/dashboard/rx-api/prescriptions/{$draft['id']}", draftPayload($final, $changed))->assertStatus(409);

    $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/void", ['reason' => 'Wrong patient'])->assertOk();
    $this->putJson("/dashboard/rx-api/prescriptions/{$draft['id']}", draftPayload($again, $changed))->assertStatus(409);
    $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/finalize")->assertStatus(409);
});

it('saves a template without any patient history', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);

    $content = rxContent();
    unset($content['history']);

    $this->postJson('/dashboard/rx-api/templates', ['name' => 'No history', 'content' => $content])
        ->assertCreated()
        ->assertJsonPath('data.name', 'No history');
});

it('never stores patient history or vitals inside a template', function (): void {
    [$user, $doctor] = rxDoctor();
    $this->actingAs($user);

    $this->postJson('/dashboard/rx-api/templates', ['name' => 'Viaweb', 'content' => rxContent(['history' => ['allergies' => [['text' => 'Penicillin', 'note' => '']]]])])->assertCreated();

    $direct = RxTemplate::query()->create(['doctor_id' => $doctor->id, 'name' => 'Direct', 'content' => rxContent(['history' => ['allergies' => [['text' => 'Penicillin', 'note' => '']]]])]);
    $direct->update(['content' => [...$direct->content, 'history' => ['family' => [['text' => 'Diabetes', 'note' => '']]]]]);

    foreach (RxTemplate::query()->where('doctor_id', $doctor->id)->get() as $template) {
        expect($template->content)->not->toHaveKey('history')->and($template->content)->not->toHaveKey('vitals');
    }

    $listed = $this->getJson('/dashboard/rx-api/templates')->assertOk()->json('data');

    foreach ($listed as $template) {
        expect($template['content'])->not->toHaveKey('history')->and($template['content'])->not->toHaveKey('vitals');
    }
});

it('creates a follow-up draft from a finalized prescription and links it to the parent', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);
    $patient = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Follow Me', 'gender' => 'female'])->json('data');
    $draft = $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $patient['id']])->json('data');

    $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/follow-up")->assertUnprocessable();

    $content = rxContent(['followUp' => ['mode' => 'after', 'value' => '7', 'unit' => 'day', 'date' => '', 'note' => '']]);
    $this->putJson("/dashboard/rx-api/prescriptions/{$draft['id']}", draftPayload($draft, $content));
    $parent = $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/finalize")->json('data');

    $child = $this->postJson("/dashboard/rx-api/prescriptions/{$parent['id']}/follow-up")->assertCreated()->json('data');

    expect($child['follow_up_of_id'])->toBe($parent['id'])
        ->and($child['status'])->toBe('draft')
        ->and($child['patient']['id'])->toBe($patient['id'])
        ->and($child['content']['medicines'][0]['name'])->toBe('Tab. Napa 500 mg')
        ->and($child['content']['followUp']['mode'])->toBe('none');

    $again = $this->postJson("/dashboard/rx-api/prescriptions/{$parent['id']}/follow-up")->json('data');
    expect($again['id'])->toBe($child['id']);

    $rows = collect($this->getJson('/dashboard/rx-api/prescriptions')->json('data'));
    expect($rows->firstWhere('id', $parent['id'])['follow_up_id'])->toBe($child['id'])
        ->and($rows->firstWhere('id', $child['id'])['follow_up_of_id'])->toBe($parent['id'])
        ->and($rows->firstWhere('id', $child['id'])['follow_up_of_number'])->toBe($parent['number']);
});

it('starts the next prescription and the follow-up with an allergy noted after the last one', function (string $kind): void {
    [$user] = rxDoctor();
    $this->actingAs($user);
    $details = ['name' => 'Rahela Khatun', 'gender' => 'female', 'phone' => '01711223344'];
    $patient = $this->postJson('/dashboard/rx-api/patients', [...$details, 'allergies' => ['Penicillin']])->assertCreated()->json('data');
    $saved = savedRxWithAllergies($this, $patient, [['text' => 'Penicillin', 'note' => 'rash', 'severity' => 'severe']]);
    $this->putJson("/dashboard/rx-api/patients/{$patient['id']}", [...$details, 'allergies' => ['penicillin', 'Sulfa drugs']])->assertOk();

    $response = $kind === 'follow-up'
        ? $this->postJson("/dashboard/rx-api/prescriptions/{$saved['id']}/follow-up")
        : $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $patient['id']]);

    $response->assertCreated()->assertJsonPath('data.content.history.allergies', [
        ['text' => 'Penicillin', 'note' => 'rash', 'severity' => 'severe'],
        ['text' => 'Sulfa drugs', 'note' => '', 'severity' => ''],
    ]);
})->with(['next prescription', 'follow-up']);

it('never starts a prescription with more allergies than can be saved', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);
    $known = array_map(fn (int $number): string => "Allergy {$number}", range(1, 30));
    $patient = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Many Allergies', 'gender' => 'male', 'allergies' => $known])->assertCreated()->json('data');
    savedRxWithAllergies($this, $patient, [['text' => 'Written by hand', 'note' => '']]);

    $draft = $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $patient['id']])->assertCreated()->json('data');

    expect($draft['content']['history']['allergies'])->toHaveCount(30)
        ->and($draft['content']['history']['allergies'][0]['text'])->toBe('Written by hand');
    $this->putJson("/dashboard/rx-api/prescriptions/{$draft['id']}", draftPayload($draft, $draft['content']))->assertOk();
});

it('shows a patient with their prescriptions', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);
    $patient = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Detail Patient', 'gender' => 'male', 'phone' => '01712345678'])->json('data');
    $draft = $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $patient['id']])->json('data');
    $this->putJson("/dashboard/rx-api/prescriptions/{$draft['id']}", draftPayload($draft, rxContent()));
    $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/finalize");

    $response = $this->getJson("/dashboard/rx-api/patients/{$patient['id']}")->assertOk();

    expect($response->json('data.patient.name'))->toBe('Detail Patient')
        ->and($response->json('data.prescriptions'))->toHaveCount(1);

    $other = User::factory()->create();
    Doctor::factory()->create(['user_id' => $other->id]);
    $this->actingAs($other)->getJson("/dashboard/rx-api/patients/{$patient['id']}")->assertNotFound();
});

it('locks a finalized prescription from the next day and only allows a follow-up', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);
    $patient = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Locked Patient', 'gender' => 'male'])->json('data');
    $draft = $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $patient['id']])->json('data');
    $this->putJson("/dashboard/rx-api/prescriptions/{$draft['id']}", draftPayload($draft, rxContent()));
    $saved = $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/finalize")->assertOk()->json('data');

    expect($saved['locked'])->toBeFalse();
    $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/finalize")->assertOk();

    $this->travel(1)->days();

    $this->getJson("/dashboard/rx-api/prescriptions/{$draft['id']}")->assertOk()->assertJsonPath('data.locked', true);
    $this->putJson("/dashboard/rx-api/prescriptions/{$draft['id']}", draftPayload($saved, rxContent()))->assertStatus(409);
    $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/finalize")->assertStatus(409);
    $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/amend", ['reason' => 'Late fix'])->assertStatus(409);
    $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/void", ['reason' => 'Late void'])->assertStatus(409);
    $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/follow-up")->assertCreated()->assertJsonPath('data.follow_up_of_id', $draft['id']);
});

it('renders the patient page with their prescriptions', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);
    $patient = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Page Patient', 'gender' => 'female'])->json('data');

    $this->get("/dashboard/prescriptions/patients/{$patient['id']}")->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard/Prescriptions/PatientShow')
        ->where('patient.name', 'Page Patient')
        ->has('prescriptions', 0));
});

it('saves a prescription that has any one item', function (string $section): void {
    [$user] = rxDoctor();
    $this->actingAs($user);
    $patient = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Rahela', 'gender' => 'female'])->json('data');
    $draft = $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $patient['id']])->json('data');
    $rows = rxContent(['investigations' => [['text' => 'Complete Blood Count', 'note' => '']]])[$section];

    $this->putJson("/dashboard/rx-api/prescriptions/{$draft['id']}", draftPayload($draft, [...RxDefaults::content(), $section => $rows]))->assertOk();
    $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/finalize")->assertOk()->assertJsonPath('data.status', 'finalized');
})->with(['complaints', 'diagnoses', 'medicines', 'investigations']);

it('stores section heights and rejects one taller than the page', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);
    $layout = rxLayout();
    $layout['sections'][0]['height'] = 42.5;

    $this->putJson('/dashboard/rx-api/settings/layout', $layout)->assertOk()->assertJsonPath('data.layout.sections.0.height', 42.5);

    $layout['sections'][0]['height'] = 251;
    $this->putJson('/dashboard/rx-api/settings/layout', $layout)->assertJsonValidationErrors('sections.0.height');
});

it('stores padding and margin for a section, its title and its content', function (): void {
    [$user] = rxDoctor();
    $this->actingAs($user);
    $layout = rxLayout();
    $spacing = [
        'section' => ['margin' => ['top' => 0.2], 'padding' => ['left' => 0.15]],
        'title' => ['margin' => ['bottom' => 0]],
        'content' => ['padding' => ['top' => 0.1, 'right' => 1.5]],
    ];
    $layout['sections'][0]['style'] = ['size' => 10, 'gap' => 11, 'spacing' => $spacing];

    $this->putJson('/dashboard/rx-api/settings/layout', $layout)->assertOk()->assertJsonPath('data.layout.sections.0.style.spacing', $spacing);

    $layout['sections'][0]['style']['spacing'] = ['title' => ['padding' => ['top' => 1.6]], 'content' => ['margin' => ['middle' => 0.1]], 'footer' => []];
    $this->putJson('/dashboard/rx-api/settings/layout', $layout)->assertJsonValidationErrors([
        'sections.0.style.spacing',
        'sections.0.style.spacing.title.padding.top',
        'sections.0.style.spacing.content.margin',
    ]);
});

it('gives the preview panel one prescription with its print settings, only to its own doctor', function (): void {
    [$user, $doctor] = rxDoctor();
    [$other] = rxDoctor();
    $this->actingAs($user);
    $patient = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Rahela', 'gender' => 'female'])->json('data');
    $draft = $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $patient['id']])->json('data');

    $this->putJson("/dashboard/rx-api/prescriptions/{$draft['id']}", draftPayload($draft, rxContent()))->assertOk();
    $this->postJson("/dashboard/rx-api/prescriptions/{$draft['id']}/finalize")->assertOk();

    $this->getJson("/dashboard/rx-api/prescriptions/{$draft['id']}/pad")
        ->assertOk()
        ->assertJsonPath('data.document.id', $draft['id'])
        ->assertJsonPath('data.document.status', 'finalized')
        ->assertJsonPath('data.document.patient.name', 'Rahela')
        ->assertJsonPath('data.doctor.name', $doctor->fullName())
        ->assertJsonStructure(['data' => ['document' => ['content', 'verify_url'], 'settings' => ['layout', 'print'], 'chambers', 'doctor' => ['signature']]]);

    $this->actingAs($other)->getJson("/dashboard/rx-api/prescriptions/{$draft['id']}/pad")->assertNotFound();
    $this->actingAs(User::factory()->role(UserRole::Assistant)->create())->getJson("/dashboard/rx-api/prescriptions/{$draft['id']}/pad")->assertForbidden();
});
