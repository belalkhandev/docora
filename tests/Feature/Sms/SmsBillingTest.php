<?php

declare(strict_types=1);

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Database\Factories\ChamberFactory;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Prescriptions\Models\Patient;
use App\Modules\Sms\Contracts\SmsGateway;
use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Jobs\SendSmsJob;
use App\Modules\Sms\Models\SmsLog;
use App\Modules\Sms\Models\SmsPurchase;
use App\Modules\Sms\Models\SmsTemplate;
use App\Modules\Sms\Models\SmsTransaction;
use App\Modules\Sms\Models\SmsWallet;
use App\Modules\Sms\Services\SmsRates;
use App\Modules\Sms\Services\SmsService;
use App\Modules\Sms\Services\SmsTemplateService;
use App\Modules\Sms\Services\SmsWalletService;
use App\Modules\Sms\Support\SmsNumbers;
use App\Modules\Sms\Support\SmsSegments;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

function smsDoctor(float $balance = 0, string $type = 'non_masking'): array
{
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id]);
    SmsWallet::query()->create(['doctor_id' => $doctor->id, 'balance' => $balance, 'type' => $type]);

    return [$user, $doctor];
}

function smsPatient(Doctor $doctor, string $name, ?string $phone): Patient
{
    static $code = 0;

    return Patient::query()->create(['doctor_id' => $doctor->id, 'code' => 'P'.(++$code), 'name' => $name, 'phone' => $phone, 'gender' => 'male']);
}

function smsBalance(Doctor $doctor): float
{
    return (float) SmsWallet::query()->where('doctor_id', $doctor->id)->value('balance');
}

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
});

it('counts sms parts for english, bangla and long messages', function (): void {
    expect(SmsSegments::count('Hello'))->toBe(1)
        ->and(SmsSegments::count(str_repeat('a', 160)))->toBe(1)
        ->and(SmsSegments::count(str_repeat('a', 161)))->toBe(2)
        ->and(SmsSegments::count(str_repeat('a', 307)))->toBe(3)
        ->and(SmsSegments::count(str_repeat('a', 159).'{'))->toBe(2)
        ->and(SmsSegments::unicode('আপনার অ্যাপয়েন্টমেন্ট'))->toBeTrue()
        ->and(SmsSegments::count(str_repeat('ক', 70)))->toBe(1)
        ->and(SmsSegments::count(str_repeat('ক', 71)))->toBe(2)
        ->and(SmsSegments::count(str_repeat('ক', 135)))->toBe(3);
});

it('charges parts times the rate for the sender type', function (): void {
    [, $doctor] = smsDoctor(10);
    [, $masked] = smsDoctor(10, 'masking');
    $sms = app(SmsService::class);

    $log = $sms->queue('01711111111', SmsKind::Custom, str_repeat('a', 200), null, $doctor->id);
    $sms->queue('01711111111', SmsKind::Custom, 'Hello', null, $masked->id);

    expect($log->refresh())->segments->toBe(2)->status->toBe('sent')->type->toBe('non_masking')
        ->and((float) $log->cost)->toBe(1.0)
        ->and(smsBalance($doctor))->toBe(9.0)
        ->and(smsBalance($masked))->toBe(9.0)
        ->and(SmsTransaction::query()->where('doctor_id', $doctor->id)->where('type', 'charge')->value('amount'))->toEqual(-1.0);
});

it('blocks the sms without a job when the balance is too low', function (): void {
    Queue::fake();
    [, $doctor] = smsDoctor(0.4);

    $log = app(SmsService::class)->queue('01711111111', SmsKind::Custom, 'Hello', null, $doctor->id);

    expect($log->status)->toBe('blocked')
        ->and($log->error)->toBe('insufficient_balance')
        ->and(smsBalance($doctor))->toBe(0.4)
        ->and(SmsTransaction::query()->count())->toBe(0);
    Queue::assertNothingPushed();
});

it('refunds the cost when the gateway fails', function (): void {
    [, $doctor] = smsDoctor(5);
    $this->app->bind(SmsGateway::class, fn () => new class implements SmsGateway
    {
        public function send(string $recipient, string $message, bool $masking = true): void
        {
            throw new RuntimeException('gateway down');
        }
    });
    Queue::fake();

    $log = app(SmsService::class)->queue('01711111111', SmsKind::Custom, 'Hello', null, $doctor->id);
    expect(smsBalance($doctor))->toBe(4.5);

    $job = new SendSmsJob($log->id);
    $job->failed(new RuntimeException('gateway down'));
    $job->failed(new RuntimeException('gateway down'));

    expect($log->refresh())->status->toBe('failed')->refunded_at->not->toBeNull()
        ->and(smsBalance($doctor))->toBe(5.0)
        ->and(SmsTransaction::query()->where('type', 'refund')->count())->toBe(1);
});

it('does not charge platform messages', function (): void {
    $log = app(SmsService::class)->sendNow('01711111111', SmsKind::Verification, 'Your code: 123456');

    expect($log->refresh())->doctor_id->toBeNull()->status->toBe('sent')
        ->and((float) $log->cost)->toBe(0.0)
        ->and(SmsTransaction::query()->count())->toBe(0);
});

it('uses the doctor template for appointment sms and charges the doctor', function (): void {
    [, $doctor] = smsDoctor(20);
    $chamber = Chamber::factory()->create(['doctor_id' => $doctor->id, 'schedule' => ChamberFactory::schedule([], '00:00', '23:59')]);
    SmsTemplate::query()->create(['doctor_id' => $doctor->id, 'kind' => 'received', 'body' => 'Dear {patient}, request {ref} for {chamber} reached {doctor}.']);

    $this->postJson('/api/v1/appointments', [
        'chamber_id' => $chamber->id,
        'date' => CarbonImmutable::now()->addDay()->toDateString(),
        'patient_name' => 'Karim Uddin',
        'patient_phone' => '01712345678',
        'patient_gender' => 'male',
        'patient_age' => 40,
    ])->assertCreated();

    $log = SmsLog::query()->where('kind', 'received')->firstOrFail();

    expect($log->body)->toStartWith('Dear Karim Uddin, request APT-')
        ->and($log->body)->toContain($chamber->name)->not->toContain('{')
        ->and($log->doctor_id)->toBe($doctor->id)
        ->and(smsBalance($doctor))->toBeLessThan(20.0);
});

it('offers default template text with placeholders', function (): void {
    $templates = app(SmsTemplateService::class);

    expect($templates->default('confirmed'))->toContain('{doctor}')->toContain('{serial}')->toContain('{time}')
        ->and($templates->default('follow_up'))->toContain('{link}')
        ->and(SmsTemplateService::fill('Hi {patient},  see {doctor}', ['patient' => 'Rina', 'doctor' => 'Dr. A']))->toBe('Hi Rina, see Dr. A');
});

it('sends a direct sms to chosen patients and rejects it when the balance is short', function (): void {
    [$user, $doctor] = smsDoctor(1);
    $rina = smsPatient($doctor, 'Rina', '01711111111');
    $karim = smsPatient($doctor, 'Karim', '01722222222');
    $noPhone = smsPatient($doctor, 'Nobody', null);
    $other = smsPatient(Doctor::factory()->create(), 'Stranger', '01733333333');

    $this->actingAs($user)->get('/dashboard/sms/send')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Dashboard/Sms/Send')->has('patients', 2)->where('account.balance', 1));

    $this->actingAs($user)->post('/dashboard/sms/send', ['patient_ids' => [$rina->id, $karim->id, $noPhone->id, $other->id], 'body' => 'Hello {patient}, from {doctor}'])
        ->assertSessionHasNoErrors();

    expect(SmsLog::query()->where('kind', 'custom')->pluck('body', 'recipient')->all())->toBe([
        '01711111111' => 'Hello Rina, from '.$doctor->fullName(),
        '01722222222' => 'Hello Karim, from '.$doctor->fullName(),
    ])->and(smsBalance($doctor))->toBe(0.0);

    $this->actingAs($user)->post('/dashboard/sms/send', ['patient_ids' => [$rina->id], 'body' => 'Again'])->assertSessionHasErrors('body');
    $this->actingAs($user)->post('/dashboard/sms/send', ['patient_ids' => [$noPhone->id], 'body' => 'Again'])->assertSessionHasErrors('numbers');
    expect(SmsLog::query()->count())->toBe(2);
});

it('normalizes, validates and de-duplicates bangladesh mobile numbers', function (): void {
    expect(SmsNumbers::normalize('+880 1711-111111'))->toBe('01711111111')
        ->and(SmsNumbers::normalize('1811111111'))->toBe('01811111111')
        ->and(SmsNumbers::normalize('01211111111'))->toBeNull()
        ->and(SmsNumbers::normalize('0171111111'))->toBeNull()
        ->and(SmsNumbers::parse(['01711111111', '8801711111111', ' ', '12345', '01911111111']))
        ->toBe(['valid' => ['01711111111', '01911111111'], 'invalid' => ['12345'], 'duplicates' => 1]);
});

it('sends to typed numbers once each, merged with chosen patients', function (): void {
    [$user, $doctor] = smsDoctor(10);
    $rina = smsPatient($doctor, 'Rina', '01711111111');
    smsPatient($doctor, 'Karim', '01722222222');

    $this->actingAs($user)->get('/dashboard/sms/send')->assertInertia(fn (Assert $page) => $page->where('maxRecipients', 1000));

    $this->actingAs($user)->post('/dashboard/sms/send', [
        'patient_ids' => [$rina->id],
        'numbers' => ['+8801711111111', '01722222222', '8801722222222', '01833333333', '1833333333'],
        'body' => 'Hi {patient}',
    ])->assertSessionHasNoErrors();

    expect(SmsLog::query()->where('kind', 'custom')->orderBy('id')->pluck('body', 'recipient')->all())->toBe([
        '01711111111' => 'Hi Rina',
        '01722222222' => 'Hi Karim',
        '01833333333' => 'Hi',
    ])->and(smsBalance($doctor))->toBe(8.5)
        ->and(SmsLog::query()->where('doctor_id', $doctor->id)->where('status', 'sent')->count())->toBe(3);
});

it('rejects invalid numbers and an empty recipient list', function (): void {
    [$user, $doctor] = smsDoctor(10);

    $this->actingAs($user)->post('/dashboard/sms/send', ['numbers' => ['01711111111', '01211111111', 'abc'], 'body' => 'Hi'])->assertSessionHasErrors('numbers');
    $this->actingAs($user)->post('/dashboard/sms/send', ['numbers' => [], 'body' => 'Hi'])->assertSessionHasErrors('numbers');
    $this->actingAs($user)->post('/dashboard/sms/send', ['body' => 'Hi'])->assertSessionHasErrors('numbers');

    expect(SmsLog::query()->count())->toBe(0)->and(smsBalance($doctor))->toBe(10.0);
});

it('caps one send at 1000 numbers across patients and typed numbers', function (): void {
    Queue::fake();
    [$user, $doctor] = smsDoctor(1000);
    $patient = smsPatient($doctor, 'Rina', '01700000000');
    $numbers = array_map(fn (int $index): string => '0171'.str_pad((string) $index, 7, '0', STR_PAD_LEFT), range(1, 1001));

    $this->actingAs($user)->post('/dashboard/sms/send', ['numbers' => $numbers, 'body' => 'Hi'])->assertSessionHasErrors('numbers');
    $this->actingAs($user)->post('/dashboard/sms/send', ['patient_ids' => [$patient->id], 'numbers' => array_slice($numbers, 0, 1000), 'body' => 'Hi'])
        ->assertSessionHasErrors('numbers');
    $this->actingAs($user)->post('/dashboard/sms/send', ['numbers' => array_fill(0, 2001, '01711111111'), 'body' => 'Hi'])->assertSessionHasErrors('numbers');
    expect(SmsLog::query()->count())->toBe(0)->and(smsBalance($doctor))->toBe(1000.0);

    $this->actingAs($user)->post('/dashboard/sms/send', ['numbers' => [...array_slice($numbers, 0, 1000), $numbers[0]], 'body' => 'Hi'])->assertSessionHasNoErrors();

    expect(SmsLog::query()->where('status', 'queued')->count())->toBe(1000)
        ->and(smsBalance($doctor))->toBe(500.0)
        ->and(SmsTransaction::query()->where('type', 'charge')->count())->toBe(1000);
});

it('rejects a bulk send that costs more than the balance without sending any', function (): void {
    [$user, $doctor] = smsDoctor(1);

    $this->actingAs($user)->post('/dashboard/sms/send', ['numbers' => ['01711111111', '01722222222', '01733333333'], 'body' => 'Hi'])->assertSessionHasErrors('body');

    expect(SmsLog::query()->count())->toBe(0)->and(smsBalance($doctor))->toBe(1.0);
});

it('rejects a send when the balance is zero', function (): void {
    Queue::fake();
    [$user, $doctor] = smsDoctor(0);
    $rina = smsPatient($doctor, 'Rina', '01711111111');

    $this->actingAs($user)->get('/dashboard/sms/send')->assertInertia(fn (Assert $page) => $page->where('account.balance', 0)->where('account.low', true));
    $this->actingAs($user)->post('/dashboard/sms/send', ['patient_ids' => [$rina->id], 'numbers' => ['01722222222'], 'body' => 'Hi'])
        ->assertSessionHasErrors(['body' => __('sms::messages.insufficient_balance', ['cost' => '1.00'])]);

    expect(SmsLog::query()->count())->toBe(0)->and(smsBalance($doctor))->toBe(0.0);
    Queue::assertNothingPushed();
});

it('lets a doctor request credit and an admin approve, reject or adjust it', function (): void {
    [$user, $doctor] = smsDoctor();
    $admin = User::factory()->role(UserRole::Admin)->create();

    $this->actingAs($user)->post('/dashboard/sms/buy', ['amount' => 50, 'method' => 'bkash', 'transaction_ref' => 'TX123456'])->assertSessionHasErrors('amount');
    $this->actingAs($user)->post('/dashboard/sms/buy', ['amount' => 500, 'method' => 'bkash', 'transaction_ref' => 'TX123456'])->assertSessionHasNoErrors();
    $this->actingAs($user)->post('/dashboard/sms/buy', ['amount' => 300, 'method' => 'nagad', 'transaction_ref' => 'TX999999'])->assertSessionHasNoErrors();
    $this->actingAs($user)->get('/dashboard/sms/buy')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Dashboard/Sms/Buy')->has('purchases', 2)->where('minPurchase', 100));

    [$first, $second] = SmsPurchase::query()->orderBy('id')->get()->all();

    $this->actingAs($user)->patch("/admin/sms/purchases/{$first->id}", ['action' => 'approve'])->assertForbidden();
    $this->actingAs($admin)->get('/admin/sms/purchases')->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Sms/Purchases')->has('purchases.data', 2)->where('purchases.data.0.transaction_ref', fn (string $ref): bool => $ref !== ''));
    $this->actingAs($admin)->patch("/admin/sms/purchases/{$first->id}", ['action' => 'approve'])->assertSessionHasNoErrors();
    $this->actingAs($admin)->patch("/admin/sms/purchases/{$first->id}", ['action' => 'approve'])->assertSessionHasNoErrors();
    $this->actingAs($admin)->patch("/admin/sms/purchases/{$second->id}", ['action' => 'reject', 'note' => 'Payment not found'])->assertSessionHasNoErrors();

    expect(smsBalance($doctor))->toBe(500.0)
        ->and($first->refresh()->status)->toBe('approved')
        ->and($second->refresh())->status->toBe('rejected')->note->toBe('Payment not found')
        ->and(SmsTransaction::query()->where('type', 'purchase')->count())->toBe(1);

    $this->actingAs($admin)->post('/admin/sms/credit', ['doctor_id' => $doctor->id, 'amount' => -100, 'note' => 'Correction'])->assertSessionHasNoErrors();
    expect(smsBalance($doctor))->toBe(400.0)
        ->and(SmsTransaction::query()->where('type', 'adjustment')->value('note'))->toBe('Correction');
});

it('lets an admin change the sms pricing', function (): void {
    $admin = User::factory()->role(UserRole::Admin)->create();
    [, $doctor] = smsDoctor(10);

    $this->actingAs($admin)->get('/admin/sms/settings')->assertInertia(fn (Assert $page) => $page->component('Admin/Sms/Settings')->has('values.rate_non_masking'));
    $this->actingAs($admin)->put('/admin/sms/settings', ['rate_non_masking' => 0.75, 'rate_masking' => 1.5, 'min_purchase' => 200, 'payment_note' => 'bKash 01700000000'])
        ->assertSessionHasNoErrors();

    $rates = app(SmsRates::class);
    expect($rates->all())->toMatchArray(['rate_non_masking' => 0.75, 'rate_masking' => 1.5, 'min_purchase' => 200, 'payment_note' => 'bKash 01700000000'])
        ->and(app(SmsWalletService::class)->quote($doctor->id, 'Hello')['cost'])->toBe(0.75);
});

it('reports sms cost for a period and lists the log', function (): void {
    [$user, $doctor] = smsDoctor(100);
    $day = CarbonImmutable::parse('2026-11-04 10:00:00');
    $row = fn (array $attributes): array => ['doctor_id' => $doctor->id, 'recipient' => '01711111111', 'kind' => 'custom', 'body' => 'Hi', 'type' => 'non_masking', 'status' => 'sent', 'refunded_at' => null, ...$attributes];

    SmsLog::query()->insert([
        $row(['segments' => 2, 'cost' => 1, 'created_at' => $day, 'updated_at' => $day]),
        $row(['segments' => 1, 'cost' => 0.5, 'created_at' => $day->addDay(), 'updated_at' => $day]),
        $row(['segments' => 1, 'cost' => 0.5, 'created_at' => $day->addDay(), 'updated_at' => $day, 'status' => 'failed', 'refunded_at' => $day]),
        $row(['segments' => 1, 'cost' => 0, 'created_at' => $day, 'updated_at' => $day, 'status' => 'blocked', 'recipient' => '01799999999']),
        $row(['segments' => 1, 'cost' => 0.5, 'created_at' => $day->subMonth(), 'updated_at' => $day]),
    ]);

    $this->actingAs($user)->get('/dashboard/sms?mode=week&date=2026-11-04')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Dashboard/Sms/Overview')
            ->where('stats.from', '2026-10-31')->where('stats.to', '2026-11-06')
            ->where('stats.messages', 2)->where('stats.segments', 3)->where('stats.cost', 1.5)
            ->has('stats.buckets', 7)
            ->where('period.previous', '2026-10-28')->where('period.next', '2026-11-11')
            ->where('account.balance', 100)->where('account.low', false)
            ->has('recent', 5));

    $this->actingAs($user)->get('/dashboard/sms?mode=custom&from=2026-10-01&to=2026-11-30')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('stats.messages', 3)->where('stats.cost', 2)->has('stats.buckets', 61));

    $this->actingAs($user)->get('/dashboard/sms/logs?status=blocked')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Dashboard/Sms/Logs')->has('logs', 1)->where('logs.0.to', '01799999999')->where('meta.total', 1));
    $this->actingAs($user)->get('/dashboard/sms/logs?search=0171')->assertOk()->assertInertia(fn (Assert $page) => $page->where('meta.total', 4));
});

it('saves the sender type and message templates', function (): void {
    [$user, $doctor] = smsDoctor(10);

    $this->actingAs($user)->get('/dashboard/settings/sms')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Dashboard/Settings/Sms')->where('type', 'non_masking')->has('templates.system', 5)->where('templates.system.0.body', null));

    $this->actingAs($user)->put('/dashboard/settings/sms', ['type' => 'masking'])->assertSessionHasNoErrors();
    $this->actingAs($user)->put('/dashboard/settings/sms', ['type' => 'free'])->assertSessionHasErrors('type');
    $this->actingAs($user)->put('/dashboard/settings/sms/templates/confirmed', ['body' => 'Confirmed {serial}'])->assertSessionHasNoErrors();
    $this->actingAs($user)->put('/dashboard/settings/sms/templates/unknown', ['body' => 'x'])->assertNotFound();
    $this->actingAs($user)->post('/dashboard/settings/sms/custom', ['name' => 'Closed', 'body' => 'Chamber closed on Friday'])->assertSessionHasNoErrors();

    $custom = SmsTemplate::query()->where('kind', 'custom')->firstOrFail();

    expect(app(SmsWalletService::class)->quote($doctor->id, 'Hello')['cost'])->toBe(1.0)
        ->and(SmsTemplate::query()->where('kind', 'confirmed')->value('body'))->toBe('Confirmed {serial}');

    $this->actingAs($user)->put("/dashboard/settings/sms/custom/{$custom->id}", ['name' => 'Closed', 'body' => 'Closed on Saturday'])->assertSessionHasNoErrors();
    [$stranger] = smsDoctor();
    $this->actingAs($stranger)->delete("/dashboard/settings/sms/custom/{$custom->id}")->assertNotFound();
    $this->actingAs($user)->put('/dashboard/settings/sms/templates/confirmed', ['body' => ''])->assertSessionHasNoErrors();

    expect($custom->refresh()->body)->toBe('Closed on Saturday')
        ->and(SmsTemplate::query()->where('kind', 'confirmed')->exists())->toBeFalse();

    $this->actingAs($user)->delete("/dashboard/settings/sms/custom/{$custom->id}")->assertSessionHasNoErrors();
    expect(SmsTemplate::query()->count())->toBe(0);
});
