<?php

declare(strict_types=1);

use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Catalog\Models\Specialty;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Prescriptions\Models\Catalog\Advice;
use App\Modules\Prescriptions\Models\Catalog\Diagnosis;
use App\Modules\Prescriptions\Models\Catalog\ExamFinding;
use App\Modules\Prescriptions\Models\Catalog\Frequency;
use App\Modules\Prescriptions\Models\Catalog\Investigation;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\PrescriptionDiagnosis;
use App\Modules\Prescriptions\Models\PrescriptionMedicine;
use App\Modules\Prescriptions\Models\PrescriptionMedicineDosage;
use App\Modules\Prescriptions\Models\RxExamBreast;
use App\Modules\Prescriptions\Models\RxExamGynae;
use App\Modules\Prescriptions\Models\RxHistoryGynecology;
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
        'history' => [
            ...$defaults['history'],
            'conditions' => [['text' => 'Diabetes', 'note' => 'on insulin', 'kind' => 'comorbidity', 'duration' => '5 years']],
            'medications' => [['text' => 'Tab. Napa 500 mg', 'note' => '', 'frequency' => '1+1+1', 'instruction' => 'After meal', 'duration' => '1 month', 'status' => 'past']],
            'investigations' => [['text' => 'HbA1c', 'note' => '', 'date' => '2026-06-01', 'result' => '7.2', 'unit' => '%']],
            'family' => [['text' => 'Hypertension', 'note' => '', 'relation' => 'father']],
            'lifestyle' => [['text' => 'Smoking', 'note' => '10 a day', 'duration' => '3 years']],
            'surgeries' => [['text' => 'Appendectomy', 'note' => '', 'date' => '2015-03-04']],
            'allergies' => [['text' => 'Penicillin', 'note' => 'rash', 'severity' => 'severe']],
        ],
        'vitals' => [...$defaults['vitals'], 'bp' => '120/80', 'pulse' => '72', 'temperature' => '101.2', 'weight' => '70', 'height' => '170'],
        'bodyMetrics' => [...$defaults['bodyMetrics'], 'activity_level' => 'moderate', 'extra_calories' => '-300'],
        'observations' => [['text' => 'Conscious', 'note' => 'cooperative']],
        'referrals' => [['name' => 'Dr. Anwar Hossain', 'note' => 'ECHO review'], ['name' => '', 'note' => 'Needs admission'], ['name' => '', 'note' => '']],
        'specialNote' => 'Avoid heavy lifting',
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

    $patient = test()->postJson('/dashboard/rx-api/patients', ['name' => 'Rahela', 'gender' => 'female', 'date_of_birth' => '1990-05-10'])->json('data');
    $draft = test()->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $patient['id']])->json('data');

    return test()->putJson("/dashboard/rx-api/prescriptions/{$draft['id']}", [
        'content' => $content, 'date' => $draft['date'], 'lock_version' => $draft['lock_version'], 'chamber_id' => $draft['chamber_id'],
    ])->assertOk()->json('data');
}

function storageDoctor(): array
{
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id, 'specialty_id' => Specialty::query()->where('slug', 'cardiology')->value('id')]);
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
        ->and($prescription->vitals->bp_systolic)->toBe(120)
        ->and($prescription->vitals->bp_diastolic)->toBe(80)
        ->and($prescription->observations)->toHaveCount(1)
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
        ->and($actual['observations'])->toBe($expected['observations'])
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

it('stores past history with typed fields and keeps investigation results', function (): void {
    [$user] = storageDoctor();
    $saved = savedDraft($user, storageContent());
    $prescription = Prescription::query()->findOrFail($saved['id']);
    $result = $prescription->historyInvestigations->first();

    expect($result->performed_on->toDateString())->toBe('2026-06-01')
        ->and($result->result_value)->toBe('7.2')
        ->and((float) $result->result_number)->toBe(7.2)
        ->and($result->unit->en)->toBe('%')
        ->and($prescription->historyConditions->first()->kind)->toBe('comorbidity')
        ->and($prescription->historyConditions->first()->duration_type)->toBe('year')
        ->and($prescription->historyMedications->first()->status)->toBe('past')
        ->and($prescription->historyFamily->first()->relation)->toBe('father')
        ->and($prescription->historyAllergies->first()->severity)->toBe('severe')
        ->and($saved['content']['history']['investigations'][0])->toBe(['text' => 'HbA1c', 'note' => '', 'date' => '2026-06-01', 'result' => '7.2', 'unit' => '%']);
});

it('carries the previous history into the next prescription of the same patient', function (): void {
    [$user] = storageDoctor();
    $saved = savedDraft($user, storageContent());

    $this->postJson("/dashboard/rx-api/prescriptions/{$saved['id']}/finalize")->assertOk();

    $next = $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $saved['patient']['id']])->assertCreated()->json('data');

    expect($next['id'])->not->toBe($saved['id'])
        ->and($next['content']['history']['investigations'][0]['result'])->toBe('7.2')
        ->and($next['content']['history']['allergies'][0]['severity'])->toBe('severe');
});

it('calculates body metrics on the server from vitals, age, gender and activity', function (): void {
    [$user] = storageDoctor();
    $saved = savedDraft($user, storageContent());
    $metrics = Prescription::query()->findOrFail($saved['id'])->bodyMetrics;
    $age = (int) CarbonImmutable::parse('1990-05-10')->diffInYears($saved['date']);
    $bmr = (int) round(10 * 70 + 6.25 * 170 - 5 * $age - 161);

    expect((float) $metrics->bmi)->toBe(24.2)
        ->and($metrics->bmi_category)->toBe('Normal')
        ->and((float) $metrics->bsa)->toBe(1.82)
        ->and($metrics->bmr)->toBe($bmr)
        ->and($metrics->tdee)->toBe((int) round($bmr * 1.55))
        ->and($metrics->target_calories)->toBe((int) round($bmr * 1.55) - 300)
        ->and((float) $metrics->ideal_bmi)->toBe(22.0)
        ->and((float) $metrics->ideal_weight)->toBe(63.6)
        ->and($saved['content']['bodyMetrics']['bmi'])->toBe('24.2')
        ->and($saved['content']['bodyMetrics']['activity_level'])->toBe('moderate');
});

it('converts pounds and inches before calculating and shows ideal weight in the chosen unit', function (): void {
    [$user] = storageDoctor();
    $saved = savedDraft($user, storageContent([
        'vitals' => [...RxDefaults::content()['vitals'], 'weight' => '154.3', 'weight_unit' => 'lb', 'height' => '66.93', 'height_unit' => 'in'],
        'bodyMetrics' => [...RxDefaults::content()['bodyMetrics'], 'ideal_weight_unit' => 'lb'],
    ]));

    expect($saved['content']['bodyMetrics']['bmi'])->toBe('24.2')
        ->and($saved['content']['bodyMetrics']['ideal_weight_unit'])->toBe('lb')
        ->and($saved['content']['bodyMetrics']['ideal_weight'])->toBe('140.2')
        ->and($saved['content']['vitals']['weight_unit'])->toBe('lb');
});

it('carries the activity level into the next prescription without stale results', function (): void {
    [$user] = storageDoctor();
    $saved = savedDraft($user, storageContent());

    $this->postJson("/dashboard/rx-api/prescriptions/{$saved['id']}/finalize")->assertOk();

    $next = $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $saved['patient']['id']])->assertCreated()->json('data');

    expect($next['content']['bodyMetrics']['activity_level'])->toBe('moderate')
        ->and($next['content']['bodyMetrics']['extra_calories'])->toBe('');
});

it('stores referrals with optional name and note and a special note', function (): void {
    [$user] = storageDoctor();
    $saved = savedDraft($user, storageContent());

    expect($saved['content']['referrals'])->toBe([['name' => 'Dr. Anwar Hossain', 'note' => 'ECHO review'], ['name' => '', 'note' => 'Needs admission']])
        ->and($saved['content']['specialNote'])->toBe('Avoid heavy lifting')
        ->and(Prescription::query()->find($saved['id'])->referrals)->toHaveCount(2);
});

function gynaeDoctor(): array
{
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id, 'specialty_id' => Specialty::query()->where('slug', 'gynecology')->value('id')]);
    Chamber::factory()->create(['doctor_id' => $doctor->id]);

    return [$user, $doctor];
}

function gynaeContent(): array
{
    $defaults = RxDefaults::content();

    return storageContent([
        'gynaeHistory' => [
            ...$defaults['gynaeHistory'],
            'cycle_type' => 'irregular', 'menstrual_days' => '5', 'cycle_days' => '35', 'menarche_age' => '13',
            'lmp' => '2026-10-01', 'edd' => '2027-07-08', 'marital_status' => 'married', 'married_years' => '6',
            'gravida' => '3', 'para_term' => '2', 'para_preterm' => '0', 'abortions' => '1', 'living_children' => '2',
            'last_child_age' => '3 years', 'contraception_method' => 'pill',
        ],
        'gynaeExam' => [
            ...$defaults['gynaeExam'],
            'sfh' => '28', 'fetal_movement' => 'present', 'fhs_status' => 'present', 'fhs_rate' => '144',
            'presentation' => 'Cephalic', 'cervix' => 'Closed', 'membrane' => 'Intact', 'speculum_cervix' => 'Healthy',
            'abdomen_status' => 'nad', 'bimanual_uterus_size' => '8', 'bimanual_uterus_unit' => 'week',
            'cmt' => 'negative', 'bleeding' => 'absent', 'wound_status' => 'healthy', 'other_findings' => 'No other finding',
        ],
        'breastExam' => [
            'left' => [...RxDefaults::breastSide(), 'lump' => true, 'lump_uoq' => true, 'lump_size' => '2.5', 'lump_size_unit' => 'cm', 'margin' => 'Irregular', 'consistency' => 'Hard', 'node_lateral' => true, 'node_count' => '2', 'note' => 'Review in 2 weeks'],
            'right' => RxDefaults::breastSide(),
        ],
    ]);
}

it('stores gynecology history and examinations for a gynecology doctor', function (): void {
    [$user] = gynaeDoctor();
    $content = gynaeContent();
    $saved = savedDraft($user, $content);
    $prescription = Prescription::query()->findOrFail($saved['id']);

    expect($prescription->historyGynecology->gravida)->toBe(3)
        ->and($prescription->historyGynecology->lmp->toDateString())->toBe('2026-10-01')
        ->and($prescription->historyGynecology->last_child_age_type)->toBe('year')
        ->and($prescription->examGynae->presentation->en)->toBe('Cephalic')
        ->and($prescription->examGynae->presentation->kind)->toBe('presentation')
        ->and($prescription->examBreasts)->toHaveCount(1)
        ->and($prescription->examBreasts->first()->side)->toBe('left');

    $expected = RxDefaults::normalize($content);

    expect($saved['content']['gynaeHistory'])->toBe($expected['gynaeHistory'])
        ->and($saved['content']['gynaeExam'])->toBe($expected['gynaeExam'])
        ->and($saved['content']['breastExam']['left'])->toBe($expected['breastExam']['left'])
        ->and($saved['content']['breastExam']['right'])->toBe($expected['breastExam']['right']);
});

it('keeps the same finding name separate per finding kind', function (): void {
    [$user, $doctor] = gynaeDoctor();

    savedDraft($user, gynaeContent());

    expect(ExamFinding::query()->where('doctor_id', $doctor->id)->where('en', 'Closed')->value('kind'))->toBe('cervix')
        ->and(ExamFinding::query()->where('doctor_id', $doctor->id)->where('en', 'Irregular')->value('kind'))->toBe('lump_margin');
});

it('ignores gynecology data for doctors of other specialties', function (): void {
    [$user] = storageDoctor();
    $saved = savedDraft($user, gynaeContent());

    expect(RxHistoryGynecology::query()->count())->toBe(0)
        ->and(RxExamGynae::query()->count())->toBe(0)
        ->and(RxExamBreast::query()->count())->toBe(0)
        ->and($saved['content']['gynaeHistory']['gravida'])->toBe('');
});

it('rejects invalid gynecology values', function (): void {
    [$user] = gynaeDoctor();
    $saved = savedDraft($user, storageContent());

    $this->putJson("/dashboard/rx-api/prescriptions/{$saved['id']}", [
        'content' => storageContent(['gynaeHistory' => [...RxDefaults::content()['gynaeHistory'], 'cycle_type' => 'weekly', 'lmp' => 'yesterday']]),
        'date' => $saved['date'], 'lock_version' => $saved['lock_version'], 'chamber_id' => $saved['chamber_id'],
    ])->assertUnprocessable()->assertJsonValidationErrors(['content.gynaeHistory.cycle_type', 'content.gynaeHistory.lmp']);
});

it('carries the gynecology history into the next prescription', function (): void {
    [$user] = gynaeDoctor();
    $saved = savedDraft($user, gynaeContent());

    $this->postJson("/dashboard/rx-api/prescriptions/{$saved['id']}/finalize")->assertOk();
    $next = $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $saved['patient']['id']])->assertCreated()->json('data');

    expect($next['content']['gynaeHistory']['gravida'])->toBe('3')
        ->and($next['content']['gynaeExam']['sfh'])->toBe('');
});
