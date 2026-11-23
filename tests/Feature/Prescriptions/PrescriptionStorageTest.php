<?php

declare(strict_types=1);

use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Prescriptions\Models\Catalog\Advice;
use App\Modules\Prescriptions\Models\Catalog\Diagnosis;
use App\Modules\Prescriptions\Models\Catalog\Frequency;
use App\Modules\Prescriptions\Models\Catalog\Investigation;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\PrescriptionDiagnosis;
use App\Modules\Prescriptions\Models\PrescriptionMedicine;
use App\Modules\Prescriptions\Models\PrescriptionMedicineDosage;
use App\Modules\Prescriptions\Support\RxDefaults;
use Carbon\CarbonImmutable;

function storageContent(array $overrides = []): array
{
    $defaults = RxDefaults::content();

    return [
        ...$defaults,
        'complaints' => [['text' => 'Fever', 'duration' => '3 days', 'note' => 'High grade'], ['text' => 'Cough', 'duration' => 'Continue', 'note' => '']],
        'examinations' => [['text' => 'Anaemia', 'value' => 'Mild']],
        'diagnoses' => [['text' => 'Viral fever', 'certainty' => 'suspected']],
        'investigations' => [['text' => 'Complete Blood Count', 'instruction' => 'Fasting']],
        'advices' => ['Drink plenty of water'],
        'history' => [...$defaults['history'], 'conditions' => [['text' => 'Diabetes', 'note' => '']]],
        'vitals' => [...$defaults['vitals'], 'bp' => '120/80', 'pulse' => '72'],
        'medicines' => [[
            'name' => 'Tab. Napa 500 mg', 'generic' => 'Paracetamol', 'form' => 'Tab.', 'note' => 'If needed', 'custom' => false,
            'steps' => [
                ['frequency' => '1+1+1', 'instruction' => 'After meal', 'duration' => '5 days'],
                ['frequency' => '0+0+1', 'instruction' => '', 'duration' => '2 weeks'],
            ],
        ]],
        'followUp' => ['mode' => 'after', 'value' => '7', 'unit' => 'day', 'date' => '', 'note' => '', 'advices' => ['Bring all reports']],
        'custom' => ['custom_plan' => [['text' => 'Review in clinic', 'duration' => '', 'note' => 'soon']]],
        ...$overrides,
    ];
}

function savedDraft(User $user, array $content): array
{
    test()->actingAs($user);

    $patient = test()->postJson('/dashboard/rx-api/patients', ['name' => 'Rahela', 'gender' => 'female'])->json('data');
    $draft = test()->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $patient['id']])->json('data');

    return test()->putJson("/dashboard/rx-api/prescriptions/{$draft['id']}", [
        'content' => $content, 'date' => $draft['date'], 'lock_version' => $draft['lock_version'], 'chamber_id' => $draft['chamber_id'],
    ])->assertOk()->json('data');
}

function storageDoctor(): array
{
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id]);
    Chamber::factory()->create(['doctor_id' => $doctor->id]);

    return [$user, $doctor];
}

beforeEach(function (): void {
    $this->seed([CatalogSeeder::class]);
    Drug::query()->create(['brand' => 'Napa', 'generic' => 'Paracetamol', 'form' => 'Tab.', 'strength' => '500 mg', 'classes' => ['Analgesic'], 'is_sanitized' => true]);
    Investigation::query()->create(['en' => 'Complete Blood Count', 'is_sanitized' => true]);
    Frequency::query()->create(['en' => '1+1+1', 'bn' => '১+১+১', 'is_sanitized' => true]);
});

it('stores every section in its own table and rebuilds the same content', function (): void {
    [$user] = storageDoctor();
    $content = storageContent();
    $saved = savedDraft($user, $content);
    $prescription = Prescription::query()->findOrFail($saved['id']);

    expect($prescription->complaints)->toHaveCount(2)
        ->and($prescription->medicines->first()->dosages)->toHaveCount(2)
        ->and($prescription->vitals->pluck('value', 'type')->all())->toBe(['bp' => '120/80', 'pulse' => '72'])
        ->and($prescription->followUpAdvices)->toHaveCount(1)
        ->and($prescription->follow_up_date->toDateString())->toBe(CarbonImmutable::parse($prescription->date)->addDays(7)->toDateString());

    $expected = RxDefaults::normalize($content);
    $actual = $prescription->fresh()->content;

    expect($actual['medicines'])->toBe($expected['medicines'])
        ->and($actual['complaints'])->toBe($expected['complaints'])
        ->and($actual['examinations'])->toBe($expected['examinations'])
        ->and($actual['diagnoses'])->toBe($expected['diagnoses'])
        ->and($actual['investigations'])->toBe($expected['investigations'])
        ->and($actual['advices'])->toBe($expected['advices'])
        ->and($actual['history'])->toBe($expected['history'])
        ->and($actual['vitals'])->toBe($expected['vitals'])
        ->and($actual['custom'])->toBe($expected['custom'])
        ->and($actual['followUp']['advices'])->toBe(['Bring all reports'])
        ->and($actual['followUp']['mode'])->toBe('date')
        ->and($actual['followUp']['date'])->toBe($prescription->follow_up_date->toDateString());
});

it('parses durations into a value and a type', function (): void {
    [$user] = storageDoctor();
    $saved = savedDraft($user, storageContent());

    $dosages = PrescriptionMedicineDosage::query()->orderBy('position')->get();

    expect($dosages[0]->duration)->toBe(5)->and($dosages[0]->duration_type)->toBe('day')
        ->and($dosages[1]->duration)->toBe(2)->and($dosages[1]->duration_type)->toBe('week')
        ->and(Prescription::query()->find($saved['id'])->complaints->last()->duration_type)->toBe('continue');
});

it('replaces rows when a draft is saved again', function (): void {
    [$user] = storageDoctor();
    $saved = savedDraft($user, storageContent());

    $this->putJson("/dashboard/rx-api/prescriptions/{$saved['id']}", [
        'content' => storageContent(['medicines' => [], 'advices' => []]),
        'date' => $saved['date'], 'lock_version' => $saved['lock_version'], 'chamber_id' => $saved['chamber_id'],
    ])->assertOk();

    expect(PrescriptionMedicine::query()->count())->toBe(0)->and(PrescriptionMedicineDosage::query()->count())->toBe(0);
});

it('links catalog rows and creates unsanitized doctor owned entries for new text', function (): void {
    [$user, $doctor] = storageDoctor();
    savedDraft($user, storageContent());

    $global = Investigation::query()->where('en', 'Complete Blood Count')->first();
    $diagnosis = Diagnosis::query()->where('en', 'Viral fever')->first();
    $advice = Advice::query()->where('en', 'Drink plenty of water')->first();

    expect(PrescriptionDiagnosis::query()->value('diagnosis_id'))->toBe($diagnosis->id)
        ->and($diagnosis->doctor_id)->toBe($doctor->id)
        ->and($diagnosis->is_sanitized)->toBeFalse()
        ->and($advice->is_sanitized)->toBeFalse()
        ->and(Investigation::query()->where('en', 'Complete Blood Count')->count())->toBe(1)
        ->and($global->doctor_id)->toBeNull()
        ->and(PrescriptionMedicine::query()->first()->drug_id)->toBe(Drug::query()->where('brand', 'Napa')->value('id'));
});

it('stores a medicine that is not in the catalog as a doctor owned drug', function (): void {
    [$user, $doctor] = storageDoctor();

    $saved = savedDraft($user, storageContent(['medicines' => [[
        'name' => 'Cap. House Tonic', 'generic' => 'Herbal', 'form' => 'Cap.', 'note' => '', 'custom' => true,
        'steps' => [['frequency' => '1+0+1', 'instruction' => '', 'duration' => 'Once']],
    ]]]));

    $drug = Drug::query()->where('doctor_id', $doctor->id)->first();

    expect($drug->display_name)->toBe('Cap. House Tonic')
        ->and($drug->is_sanitized)->toBeFalse()
        ->and($saved['content']['medicines'][0]['name'])->toBe('Cap. House Tonic')
        ->and($saved['content']['medicines'][0]['custom'])->toBeTrue()
        ->and($saved['content']['medicines'][0]['steps'][0]['duration'])->toBe('Once');
});

it('keeps another doctors custom entries out of the catalog', function (): void {
    [$user] = storageDoctor();
    [$other, $otherDoctor] = storageDoctor();

    savedDraft($other, storageContent());
    savedDraft($user, storageContent(['diagnoses' => [['text' => 'Viral fever', 'certainty' => 'confirmed']]]));

    expect(Diagnosis::query()->where('en', 'Viral fever')->count())->toBe(2)
        ->and(Diagnosis::query()->where('en', 'Viral fever')->where('doctor_id', $otherDoctor->id)->count())->toBe(1);
});
