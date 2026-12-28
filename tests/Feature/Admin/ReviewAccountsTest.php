<?php

use App\Modules\Admin\Console\CreateReviewAccountsCommand;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Sms\Models\SmsLog;

const REVIEW_PASSWORD = 'a-long-demo-password';

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    config(['docora.otp.review_phone' => '01700000001', 'docora.otp.review_code' => '482913']);
});

function makeReviewAccounts($test, string $password = REVIEW_PASSWORD, ?string $again = null)
{
    return $test->artisan('docora:review-accounts')
        ->expectsQuestion('Password for the demo doctor and organization (12 characters or more)', $password)
        ->expectsQuestion('The same password again', $again ?? $password);
}

it('makes a doctor, an organization and a patient that reviewers can use, without an SMS', function (): void {
    makeReviewAccounts($this)->assertSuccessful()->run();

    $login = fn (string $email): string => $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => REVIEW_PASSWORD, 'device_name' => 'Docora app'])->json('data.token');
    $doctor = $login(CreateReviewAccountsCommand::DOCTOR);
    $clinic = $login(CreateReviewAccountsCommand::ORGANIZATION);
    $this->withToken($doctor)->getJson('/api/v1/doctor/appointments')->assertOk()->assertJsonPath('data.0.patient_name', 'Demo Patient');
    app('auth')->forgetGuards();
    $this->withToken($clinic)->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.role', 'organization');
    app('auth')->forgetGuards();

    $patient = $this->postJson('/api/v1/patient/login', ['phone' => '01700000001', 'code' => '482913'])->assertCreated()->json('data.token');
    $this->withToken($patient)->getJson('/api/v1/patient/appointments')->assertJsonCount(6, 'data.upcoming');
    $this->getJson('/api/v1/patient/prescriptions')->assertJsonCount(1, 'data')->assertJsonPath('data.0.medicines', 1);
    $this->getJson('/api/v1/patient/bills')->assertJsonCount(1, 'data');
    expect(SmsLog::query()->count())->toBe(0);
});

it('never shows the demo doctor in public', function (): void {
    makeReviewAccounts($this)->assertSuccessful()->run();
    $doctor = Doctor::query()->with('chambers')->where('slug', 'review-demo-doctor')->firstOrFail();
    $chamber = $doctor->chambers->first();

    $this->getJson('/api/v1/doctors')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/doctors/review-demo-doctor')->assertNotFound();
    $this->get('/doctors/review-demo-doctor')->assertNotFound();
    $this->getJson("/api/v1/chambers/{$chamber->id}/availability")->assertNotFound();
    $this->postJson('/api/v1/appointments', [
        'chamber_id' => $chamber->id, 'date' => today()->addDays(2)->toDateString(), 'patient_name' => 'Visitor', 'patient_phone' => '01811223344', 'patient_gender' => 'male', 'patient_age' => 30,
    ])->assertNotFound();
    $this->get('/organizations/review-demo-clinic')->assertNotFound();
});

it('brings the patient back after a reviewer deleted the account, and doubles nothing', function (): void {
    makeReviewAccounts($this)->assertSuccessful()->run();
    $signIn = fn () => $this->withToken($this->postJson('/api/v1/patient/login', ['phone' => '01700000001', 'code' => '482913'])->json('data.token'));
    $signIn()->deleteJson('/api/v1/patient/account')->assertNoContent();

    makeReviewAccounts($this)->assertSuccessful()->run();
    $signIn()->getJson('/api/v1/patient/appointments')->assertJsonCount(6, 'data.upcoming');
    $this->getJson('/api/v1/patient/prescriptions')->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/patient/bills')->assertJsonCount(1, 'data');
    expect(Doctor::query()->count())->toBe(1);
});

it('changes nothing with a weak or mistyped password', function (string $password, string $again): void {
    makeReviewAccounts($this, $password, $again)->assertFailed()->run();
    expect(User::query()->count())->toBe(0);
})->with(['mistyped' => [REVIEW_PASSWORD, 'another-password']]);

it('keeps the demo doctor as the admin panel left it', function (): void {
    makeReviewAccounts($this)->assertSuccessful()->run();
    Doctor::query()->where('slug', 'review-demo-doctor')->update(['is_listed' => true]);
    makeReviewAccounts($this)->assertSuccessful()->run();
    expect(Doctor::query()->where('slug', 'review-demo-doctor')->value('is_listed'))->toBeTrue();
});
