<?php

declare(strict_types=1);

use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\RxDosageDefault;
use App\Modules\Prescriptions\Services\DosageSuggestionService;
use Illuminate\Support\Str;

const NAPA = 'Tablet Napa 500 mg';
const ACE = 'Tablet Ace 500 mg';

function doseDoctor(): array
{
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id]);
    Chamber::factory()->create(['doctor_id' => $doctor->id]);

    return [$user, $doctor];
}

function doseDrug(string $brand, string $form = 'Tablet', string $strength = '500 mg', array $extra = []): Drug
{
    return Drug::query()->create(['brand' => $brand, 'generic' => 'Paracetamol', 'form' => $form, 'strength' => $strength, 'classes' => [], ...$extra]);
}

function doseStep(string $frequency, string $instruction = 'After meal', string $duration = '5 days'): array
{
    return ['frequency' => $frequency, 'instruction' => $instruction, 'duration' => $duration];
}

function doseHistory(Doctor $doctor, array $steps, string $name = NAPA, string $age = '34 years', string $status = 'finalized'): void
{
    $patient = sharedPatient($doctor, ['code' => 'PT-'.Str::random(6), 'name' => 'Karim', 'gender' => 'male', 'age' => $age]);

    Prescription::query()->create([
        'doctor_id' => $doctor->id,
        'patient_id' => $patient->id,
        'status' => $status,
        'date' => '2026-11-01',
        'content' => ['medicines' => [['name' => $name, 'generic' => 'Paracetamol', 'steps' => $steps]]],
    ]);

    app(DosageSuggestionService::class)->forget($doctor->id);
}

function doseList(string $name = NAPA, ?int $age = null): array
{
    return test()->getJson('/dashboard/rx-api/dosage?'.http_build_query(array_filter(['name' => $name, 'age' => $age], fn ($value) => $value !== null)))
        ->assertOk()
        ->json('data.suggestions');
}

function summary(array $suggestions): array
{
    return array_map(fn (array $item): array => [$item['source'], $item['steps'][0]['frequency'], $item['autofill']], $suggestions);
}

beforeEach(function (): void {
    $this->seed([CatalogSeeder::class]);
    doseDrug('Napa');
    doseDrug('Ace');

    [$user, $this->doctor] = doseDoctor();
    $this->actingAs($user);
});

it('keeps the saved default first however often another dose is written', function (): void {
    $this->putJson('/dashboard/rx-api/dosage-defaults', ['name' => NAPA, 'steps' => [doseStep('1+0+1')]])->assertOk();

    doseHistory($this->doctor, [doseStep('1+1+1')]);
    doseHistory($this->doctor, [doseStep('1+1+1')]);

    expect(summary(doseList()))->toBe([['default', '1+0+1', true], ['usual', '1+1+1', false]]);
});

it('replaces and removes the default, keeping every step', function (): void {
    $this->putJson('/dashboard/rx-api/dosage-defaults', ['name' => NAPA, 'steps' => [doseStep('1+0+1')]])->assertOk();
    $id = $this->putJson('/dashboard/rx-api/dosage-defaults', ['name' => NAPA, 'steps' => [doseStep('1+1+1'), doseStep('SOS', 'If fever'), doseStep('', '', '')]])
        ->assertOk()
        ->json('data.id');

    expect(RxDosageDefault::query()->count())->toBe(1)
        ->and(doseList()[0]['steps'])->toBe([doseStep('1+1+1'), doseStep('SOS', 'If fever')])
        ->and(doseList()[0]['default_id'])->toBe($id);

    $this->deleteJson("/dashboard/rx-api/dosage-defaults/{$id}")->assertNoContent();

    expect(doseList())->toBe([]);
});

it('rejects a default with an empty dose', function (): void {
    $this->putJson('/dashboard/rx-api/dosage-defaults', ['name' => NAPA, 'steps' => [doseStep('', '', '')]])
        ->assertJsonValidationErrorFor('steps');
});

it('never shows or deletes another doctors default', function (): void {
    $id = $this->putJson('/dashboard/rx-api/dosage-defaults', ['name' => NAPA, 'steps' => [doseStep('1+0+1')]])->json('data.id');

    [$other] = doseDoctor();
    $this->actingAs($other);

    expect(doseList())->toBe([]);
    $this->deleteJson("/dashboard/rx-api/dosage-defaults/{$id}")->assertNotFound();
    expect(RxDosageDefault::query()->count())->toBe(1);
});

it('lists at most five distinct doses', function (): void {
    foreach (['1+0+0', '0+1+0', '0+0+1', '1+0+1', '1+1+0', '0+1+1', '1+1+1'] as $frequency) {
        doseHistory($this->doctor, [doseStep($frequency)]);
    }
    $this->putJson('/dashboard/rx-api/dosage-defaults', ['name' => NAPA, 'steps' => [doseStep('1+1+1')]])->assertOk();

    $frequencies = array_column(array_column(array_column(doseList(), 'steps'), 0), 'frequency');

    expect($frequencies)->toHaveCount(5)->toBe(array_values(array_unique($frequencies)))->and($frequencies[0])->toBe('1+1+1');
});

it('shares history and the default across equivalent brands only', function (): void {
    doseDrug('Napa XR');
    doseDrug('Slowpar', 'Tablet (Extended Release)');
    doseDrug('Napa', 'Tablet', '650 mg');
    doseDrug('Legacy', 'Tab.', '500mg');
    doseHistory($this->doctor, [doseStep('1+1+1')]);

    expect(summary(doseList(ACE)))->toBe([['generic', '1+1+1', true]])
        ->and(doseList(ACE)[0]['from'])->toBe(NAPA)
        ->and(summary(doseList('Tab. Legacy 500mg')))->toBe([['generic', '1+1+1', true]])
        ->and(doseList('Tablet Napa XR 500 mg'))->toBe([])
        ->and(doseList('Tablet (Extended Release) Slowpar 500 mg'))->toBe([])
        ->and(doseList('Tablet Napa 650 mg'))->toBe([]);

    $this->putJson('/dashboard/rx-api/dosage-defaults', ['name' => ACE, 'steps' => [doseStep('0+0+1')]])->assertOk();

    expect(doseList()[0]['source'])->toBe('default')
        ->and(doseList('Tablet Napa XR 500 mg'))->toBe([]);

    $this->putJson('/dashboard/rx-api/dosage-defaults', ['name' => 'Tablet Napa XR 500 mg', 'steps' => [doseStep('1+0+0')]])->assertOk();

    expect(doseList('Tablet (Extended Release) Slowpar 500 mg')[0]['source'])->toBe('default');
});

it('never auto-fills an adult dose for a child', function (): void {
    doseHistory($this->doctor, [doseStep('1+1+1')]);
    $this->putJson('/dashboard/rx-api/dosage-defaults', ['name' => NAPA, 'age' => 34, 'steps' => [doseStep('1+0+1')]])->assertOk();

    expect(summary(doseList(age: 7)))->toBe([['adult', '1+0+1', false], ['adult', '1+1+1', false]]);
    $this->getJson('/dashboard/rx-api/drugs?q=napa&age=7')->assertOk()->assertJsonPath('data.0.suggestion', null);

    $this->putJson('/dashboard/rx-api/dosage-defaults', ['name' => NAPA, 'age' => 7, 'steps' => [doseStep('0+0+1')]])->assertOk();
    doseHistory($this->doctor, [doseStep('0+1+0')], age: '8 years');

    expect(array_slice(summary(doseList(age: 7)), 0, 2))->toBe([['default', '0+0+1', true], ['usual', '0+1+0', false]])
        ->and(summary(doseList(age: 12)))->toBe([['default', '1+0+1', true], ['usual', '1+1+1', false]])
        ->and(summary(doseList()))->toBe(summary(doseList(age: 40)));
});

it('learns only from finalized prescriptions', function (): void {
    doseHistory($this->doctor, [doseStep('1+0+1')], status: 'draft');
    doseHistory($this->doctor, [doseStep('1+1+1')], status: 'voided');

    expect(doseList())->toBe([]);
});

it('forgets cached history when a prescription is finalized', function (): void {
    doseHistory($this->doctor, [doseStep('1+0+1')], status: 'draft');
    $draft = Prescription::query()->latest('id')->firstOrFail();

    expect(doseList())->toBe([]);

    $this->postJson("/dashboard/rx-api/prescriptions/{$draft->id}/finalize")->assertOk();

    expect(summary(doseList()))->toBe([['usual', '1+0+1', true]]);
});

it('remembers a default for a medicine that is not in the catalogue', function (): void {
    $this->putJson('/dashboard/rx-api/dosage-defaults', ['name' => 'My Own Mixture', 'steps' => [doseStep('1+0+1')]])->assertOk();

    expect(summary(doseList('  my own   mixture ')))->toBe([['default', '1+0+1', true]]);
});

it('lists equivalent brands the doctor may see, with their dose', function (): void {
    [, $other] = doseDoctor();
    doseDrug('Aceta', extra: ['company' => 'Biopharma']);
    doseDrug('Hidden', extra: ['doctor_id' => $other->id]);
    doseDrug('Retired', extra: ['is_active' => false]);
    doseDrug('Napa XR');
    doseDrug('Syrupy', 'Syrup', '500 mg');
    doseDrug('Napa', 'Tablet', '650 mg');
    doseHistory($this->doctor, [doseStep('1+1+1')], name: 'Tablet Aceta 500 mg');

    $url = '/dashboard/rx-api/drugs/alternatives?'.http_build_query(['name' => NAPA]);

    $this->getJson($url)
        ->assertOk()
        ->assertJsonPath('data.total', 2)
        ->assertJsonPath('data.items.0.brand', 'Aceta')
        ->assertJsonPath('data.items.0.used', 1)
        ->assertJsonPath('data.items.0.suggestions.0.source', 'usual')
        ->assertJsonPath('data.items.1.brand', 'Ace')
        ->assertJsonPath('data.items.1.suggestions.0.source', 'generic')
        ->assertJsonMissingPath('data.items.0.price');

    $this->getJson("{$url}&q=bioph")->assertJsonPath('data.total', 1)->assertJsonPath('data.items.0.brand', 'Aceta');
});

it('lists each similar brand once and never the chosen brand again', function (): void {
    doseDrug('Napa', 'Tab.', '500mg');
    doseDrug('Ace', 'Tab.', '500mg', ['company' => 'Square']);

    $this->getJson('/dashboard/rx-api/drugs/alternatives?'.http_build_query(['name' => NAPA]))
        ->assertJsonPath('data.total', 1)
        ->assertJsonPath('data.items.0.brand', 'Ace')
        ->assertJsonPath('data.items.0.company', 'Square');
});

it('pages the similar medicines twenty at a time', function (): void {
    foreach (range(1, 24) as $number) {
        doseDrug("Brand{$number}");
    }

    $url = '/dashboard/rx-api/drugs/alternatives?'.http_build_query(['name' => NAPA]);

    $this->getJson($url)->assertJsonCount(20, 'data.items')->assertJsonPath('data.total', 25)->assertJsonPath('data.has_more', true);
    $this->getJson("{$url}&page=2")->assertJsonCount(5, 'data.items')->assertJsonPath('data.has_more', false);
});
