<?php

declare(strict_types=1);

use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\RxSetting;
use App\Modules\Prescriptions\Models\RxTemplate;
use App\Modules\Prescriptions\Services\DrugService;
use Illuminate\Support\Facades\DB;

function duplicateDrug(int $id, string $brand, string $form, string $strength, array $classes): Drug
{
    $drug = new Drug(['brand' => $brand, 'generic' => 'Furosemide', 'form' => $form, 'strength' => $strength, 'classes' => $classes]);
    $drug->id = $id;
    $drug->save();

    return $drug;
}

function runDuplicateMerge(): void
{
    (require base_path('app/Modules/Prescriptions/Database/Migrations/2026_12_02_000001_merge_duplicate_medicines.php'))->up();
}

function allergyTerms(string $name, array $allergies): array
{
    $alerts = app(DrugService::class)->allergyAlerts([['name' => $name]], array_map(fn (string $text): array => ['text' => $text], $allergies));

    return array_map(fn (array $alert): string => explode(':', $alert['id'])[0], $alerts);
}

beforeEach(function (): void {
    $this->seed([CatalogSeeder::class]);
    $this->doctor = Doctor::factory()->create(['user_id' => User::factory()->create()->id]);

    duplicateDrug(38, 'Lasix', 'Tab.', '40 mg', ['diuretic', 'sulfonamide']);
    duplicateDrug(800, 'Lasix', 'Injection', '20 mg', ['Loop diuretics']);
    duplicateDrug(9355, 'Lasix', 'Tablet', '40 mg', ['Loop diuretics']);
});

it('moves every reference to the kept row, keeps its classes and removes the duplicate', function (): void {
    $patient = sharedPatient($this->doctor, ['code' => 'PT-1', 'name' => 'Karim', 'gender' => 'male']);
    $prescription = Prescription::query()->create([
        'doctor_id' => $this->doctor->id, 'patient_id' => $patient->id, 'status' => 'draft', 'date' => '2026-11-01',
        'content' => ['medicines' => [['name' => 'Tab. Lasix 40 mg', 'generic' => 'Furosemide', 'steps' => [['frequency' => '1+0+0', 'instruction' => '', 'duration' => '']]]]],
    ]);
    $template = RxTemplate::query()->create(['doctor_id' => $this->doctor->id, 'name' => 'Water', 'content' => ['medicines' => [['name' => 'Tab. Lasix 40 mg']], 'specialNote' => 'Tab. Lasix 40 mg daily']]);
    $setting = RxSetting::query()->create(['doctor_id' => $this->doctor->id, 'layout' => [], 'print' => [], 'presets' => ['medicines' => ['Tab. Lasix 40 mg', 'Own Mixture']]]);

    runDuplicateMerge();
    runDuplicateMerge();

    expect(Drug::query()->whereKey(38)->exists())->toBeFalse()
        ->and(DB::table('prescription_medicines')->where('prescription_id', $prescription->id)->value('drug_id'))->toBe(9355)
        ->and(Drug::query()->find(9355)->classes)->toBe(['Loop diuretics', 'diuretic', 'sulfonamide'])
        ->and($template->fresh()->content['medicines'][0]['name'])->toBe('Tablet Lasix 40 mg')
        ->and($template->fresh()->content['specialNote'])->toBe('Tab. Lasix 40 mg daily')
        ->and($setting->fresh()->presets['medicines'])->toBe(['Tablet Lasix 40 mg', 'Own Mixture']);
});

it('keeps every allergy warning the removed row used to raise', function (string $name): void {
    expect(allergyTerms('Tab. Lasix 40 mg', ['sulfonamide']))->toBe(['sulfonamide']);

    runDuplicateMerge();

    expect(allergyTerms($name, ['sulfonamide']))->toBe(['sulfonamide']);
})->with(['the new name' => 'Tablet Lasix 40 mg', 'the old name' => 'Tab. Lasix 40 mg', 'the brand alone' => 'Lasix']);

it('leaves a medicine alone when either row is not the expected one', function (): void {
    Drug::query()->whereKey(9355)->update(['strength' => '80 mg']);

    runDuplicateMerge();

    expect(Drug::query()->whereKey(38)->exists())->toBeTrue();
});
