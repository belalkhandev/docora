<?php

declare(strict_types=1);

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Services\AppointmentNotifier;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Models\SmsLog;
use App\Modules\Sms\Models\SmsPurchase;
use App\Modules\Sms\Models\SmsWallet;
use App\Modules\Sms\Services\SmsWalletService;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->owner = User::factory()->role(UserRole::Organization)->create();
    $this->organization = Organization::factory()->withOwner($this->owner)->create(['type' => 'hospital', 'settings' => ['letterhead' => ['enabled' => true]]]);
    $this->doctorUser = User::factory()->create();
    $this->doctor = Doctor::factory()->create(['user_id' => $this->doctorUser->id]);
    $this->shared = Chamber::factory()->create(['doctor_id' => $this->doctor->id]);
    $this->private = Chamber::factory()->create(['doctor_id' => $this->doctor->id]);
    $this->membership = OrganizationDoctor::query()->create([
        'organization_id' => $this->organization->id, 'doctor_id' => $this->doctor->id, 'status' => MembershipStatus::Active, 'joined_at' => now(),
        'appointments_enabled' => true, 'appointment_chambers' => [$this->shared->id],
    ]);
    SmsWallet::query()->create(['organization_id' => $this->organization->id, 'balance' => 100]);
    SmsWallet::query()->create(['doctor_id' => $this->doctor->id, 'balance' => 100]);
});

function smsVisit(Chamber $chamber, string $phone = '01711111111'): Appointment
{
    return Appointment::factory()->create(['doctor_id' => $chamber->doctor_id, 'chamber_id' => $chamber->id, 'patient_phone' => $phone]);
}

function walletOf(string $column, int $id): float
{
    return (float) SmsWallet::query()->where($column, $id)->value('balance');
}

it('charges the organization for the chambers it runs and the doctor for the rest', function (): void {
    $notifier = app(AppointmentNotifier::class);
    $this->actingAs($this->owner)->put('/org/sms/settings/templates/confirmed', ['body' => 'From the hospital, {patient}'])->assertSessionHasNoErrors();

    $notifier->notify(SmsKind::Confirmed, smsVisit($this->shared));
    $ours = SmsLog::query()->sole();

    expect($ours)->organization_id->toBe($this->organization->id)->doctor_id->toBeNull()
        ->and($ours->body)->toStartWith('From the hospital')
        ->and(walletOf('organization_id', $this->organization->id))->toBe(100 - (float) $ours->cost)
        ->and(walletOf('doctor_id', $this->doctor->id))->toBe(100.0);

    $notifier->notify(SmsKind::Confirmed, smsVisit($this->private));
    $theirs = SmsLog::query()->latest('id')->first();

    expect($theirs)->doctor_id->toBe($this->doctor->id)->organization_id->toBeNull()
        ->and($theirs->body)->not->toStartWith('From the hospital')
        ->and(walletOf('doctor_id', $this->doctor->id))->toBe(100 - (float) $theirs->cost);
});

it('refunds the organization when its sms fails', function (): void {
    app(AppointmentNotifier::class)->notify(SmsKind::Confirmed, smsVisit($this->shared));
    app(SmsWalletService::class)->refund(SmsLog::query()->sole());

    expect(walletOf('organization_id', $this->organization->id))->toBe(100.0)->and(walletOf('doctor_id', $this->doctor->id))->toBe(100.0);
});

it('follows the switches of the account that pays', function (): void {
    $this->actingAs($this->owner)->patch('/org/sms/settings/switches', ['received_sms' => false])->assertSessionHasNoErrors();
    $notifier = app(AppointmentNotifier::class);

    $notifier->notify(SmsKind::Received, smsVisit($this->shared));
    expect(SmsLog::query()->count())->toBe(0)
        ->and($this->organization->refresh()->settings['letterhead'])->toBe(['enabled' => true]);

    $notifier->notify(SmsKind::Received, smsVisit($this->private));
    expect(SmsLog::query()->sole()->doctor_id)->toBe($this->doctor->id);
});

it('takes sms away from the doctor once the organization runs every chamber', function (): void {
    $this->actingAs($this->doctorUser)->get('/dashboard/settings/sms')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('managedChambers', 1)
        ->where('managedChambers.0.organization', $this->organization->name)
        ->where('panel.doctor.smsManagedBy', null));

    $this->membership->update(['appointment_chambers' => [$this->shared->id, $this->private->id]]);

    $this->get('/dashboard/sms')->assertForbidden();
    $this->post('/dashboard/sms/buy', ['amount' => 500, 'method' => 'bkash', 'transaction_ref' => 'TX123456'])->assertForbidden();
    $this->patch('/dashboard/settings/sms/switches', ['sms_enabled' => false])->assertForbidden();
    $this->get('/dashboard/settings')->assertOk()->assertInertia(fn (Assert $page) => $page->where('panel.doctor.smsManagedBy', $this->organization->name));
});

it('lets the organization text only patients of its own chambers', function (): void {
    $own = smsVisit($this->shared, '01711111111');
    $hidden = smsVisit($this->private, '01722222222');

    $this->actingAs($this->owner)->get('/org/sms/send')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Org/Sms/Send')
        ->has('patients', 1)
        ->where('patients.0.id', $own->id)
        ->where('doctorName', $this->organization->name));

    $this->post('/org/sms/send', ['patient_ids' => [$hidden->id], 'body' => 'Hello'])->assertSessionHasErrors('numbers');
    $this->post('/org/sms/send', ['patient_ids' => [$own->id, $hidden->id], 'body' => 'Hello {patient}'])->assertSessionHasNoErrors();

    expect(SmsLog::query()->sole())->recipient->toBe('01711111111')->organization_id->toBe($this->organization->id);

    $this->get('/org/sms/logs')->assertInertia(fn (Assert $page) => $page->component('Org/Sms/Logs')->has('logs', 1));
    $this->get('/org/sms')->assertInertia(fn (Assert $page) => $page->component('Org/Sms/Overview')->where('stats.messages', 1));
});

it('adds credit to the organization when an admin approves its purchase', function (): void {
    $admin = User::factory()->role(UserRole::Admin)->create();
    $this->actingAs($this->owner)->post('/org/sms/buy', ['amount' => 500, 'method' => 'bkash', 'transaction_ref' => 'TX123456'])->assertSessionHasNoErrors();
    $purchase = SmsPurchase::query()->sole();

    $this->actingAs($admin)->get('/admin/sms/purchases')->assertInertia(fn (Assert $page) => $page
        ->where('purchases.data.0.owner_name', $this->organization->name)
        ->where('purchases.data.0.organization_id', $this->organization->id)
        ->has('organizations', 1));
    $this->patch("/admin/sms/purchases/{$purchase->id}", ['action' => 'approve'])->assertSessionHasNoErrors();
    $this->post('/admin/sms/credit', ['organization_id' => $this->organization->id, 'amount' => -50, 'note' => 'Correction'])->assertSessionHasNoErrors();
    $this->post('/admin/sms/credit', ['amount' => 50, 'note' => 'Nobody'])->assertSessionHasErrors('doctor_id');

    expect(walletOf('organization_id', $this->organization->id))->toBe(550.0)->and(walletOf('doctor_id', $this->doctor->id))->toBe(100.0);
});
