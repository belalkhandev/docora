<?php

declare(strict_types=1);

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Services\AppointmentNotifier;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\NotificationSettings;
use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Models\SmsLog;
use App\Modules\Sms\Models\SmsWallet;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->user = User::factory()->create();
    $this->doctor = Doctor::factory()->create(['user_id' => $this->user->id]);
    $this->appointment = Appointment::factory()->create(['doctor_id' => $this->doctor->id, 'chamber_id' => Chamber::factory()->create(['doctor_id' => $this->doctor->id])->id]);
    SmsWallet::query()->create(['doctor_id' => $this->doctor->id, 'balance' => 500]);
});

function sentKinds(Appointment $appointment): array
{
    foreach ([SmsKind::Received, SmsKind::Confirmed, SmsKind::Rescheduled, SmsKind::Cancelled] as $kind) {
        app(AppointmentNotifier::class)->notify($kind, $appointment);
    }

    return SmsLog::query()->orderBy('id')->pluck('kind')->map(fn ($kind): string => (string) $kind)->all();
}

it('sends only the appointment sms that are switched on', function (): void {
    $this->actingAs($this->user)->patch('/dashboard/settings/sms/switches', ['received_sms' => false, 'rescheduled_sms' => false, 'cancelled_sms' => false])->assertSessionHasNoErrors();

    $this->get('/dashboard/settings/sms')->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard/Settings/Sms')
        ->where('switches.sms_enabled', true)
        ->where('switches.confirmed_sms', true)
        ->where('switches.cancelled_sms', false));

    expect(sentKinds($this->appointment))->toBe(['confirmed']);
});

it('sends and charges nothing while sms is switched off, and keeps the other choices', function (): void {
    $this->actingAs($this->user)->patch('/dashboard/settings/sms/switches', ['cancelled_sms' => false]);
    $this->patch('/dashboard/settings/sms/switches', ['sms_enabled' => false])->assertSessionHasNoErrors();

    $this->post('/dashboard/sms/send', ['numbers' => ['01711111111'], 'body' => 'Closed today'])->assertSessionHasErrors('body');

    expect(sentKinds($this->appointment))->toBe([])
        ->and((float) SmsWallet::query()->where('doctor_id', $this->doctor->id)->value('balance'))->toBe(500.0);

    $this->patch('/dashboard/settings/sms/switches', ['sms_enabled' => true]);
    expect(sentKinds($this->appointment))->toBe(['received', 'confirmed', 'rescheduled']);
});

it('keeps appointment sms off for a doctor who had switched off the old single option', function (): void {
    $settings = NotificationSettings::from(['appointment_sms' => false]);

    expect($settings->sends(SmsKind::Confirmed))->toBeFalse()
        ->and($settings->sends(SmsKind::Cancelled))->toBeFalse()
        ->and($settings->sends(SmsKind::Prescription))->toBeTrue()
        ->and(NotificationSettings::from([...$settings->toArray(), 'confirmed_sms' => true])->sends(SmsKind::Confirmed))->toBeTrue();
});
