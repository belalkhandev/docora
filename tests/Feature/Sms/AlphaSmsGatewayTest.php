<?php

use App\Modules\Sms\Contracts\SmsGateway;
use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Models\SmsLog;
use App\Modules\Sms\Services\SmsService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    Http::preventStrayRequests();
    config(['docora.sms' => ['driver' => 'alpha', 'url' => '', 'key' => 'secret-key', 'sender' => '', 'non_masking_sender' => null]]);
});

it('sends through sms.net.bd without a sender until one is set', function (): void {
    Http::fake(['api.sms.net.bd/sendsms' => Http::response(['error' => 0, 'msg' => 'Request successfully submitted', 'data' => ['request_id' => 1]])]);

    $log = app(SmsService::class)->sendNow('01711111111', SmsKind::Verification, 'আপনার কোড 123456');

    expect($log->refresh()->status)->toBe('sent');
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.sms.net.bd/sendsms'
        && $request->method() === 'POST'
        && $request->data() === ['api_key' => 'secret-key', 'msg' => 'আপনার কোড 123456', 'to' => '01711111111']);
});

it('uses the approved sender only for masking messages', function (): void {
    config(['docora.sms.sender' => 'Docora']);
    Http::fake(['*' => Http::response(['error' => 0, 'data' => []])]);

    app(SmsGateway::class)->send('01711111111', 'Masked', true);
    app(SmsGateway::class)->send('01711111111', 'Plain', false);

    Http::assertSent(fn (Request $request): bool => $request['msg'] === 'Masked' && $request['sender_id'] === 'Docora');
    Http::assertSent(fn (Request $request): bool => $request['msg'] === 'Plain' && ! isset($request['sender_id']));
});

it('marks a message failed when sms.net.bd refuses it with a 200 answer', function (mixed $answer, string $reason): void {
    Http::fake(['*' => Http::response($answer)]);

    expect(fn () => app(SmsService::class)->sendNow('01711111111', SmsKind::Verification, 'Code'))->toThrow(RuntimeException::class);

    expect(SmsLog::query()->sole())->status->toBe('failed')->error->toContain($reason)->error->not->toContain('secret-key');
})->with([
    'no balance' => [['error' => 417, 'msg' => 'Insufficient balance'], '417'],
    'not json' => ['<html>Maintenance</html>', 'unexpected answer'],
]);

it('shows the balance and sends a test sms from the command line', function (): void {
    Http::fake([
        'api.sms.net.bd/user/balance/' => Http::response(['error' => 0, 'msg' => 'Success', 'data' => ['balance' => '125.5000']]),
        'api.sms.net.bd/sendsms' => Http::response(['error' => 0, 'data' => ['request_id' => 1]]),
    ]);

    $this->artisan('sms:check')->expectsOutputToContain('125.50')->assertSuccessful();
    Http::assertSentCount(1);

    $this->artisan('sms:check', ['phone' => '+8801711111111'])->expectsOutputToContain('01711111111')->assertSuccessful();
    Http::assertSentCount(3);

    $this->artisan('sms:check', ['phone' => '12345'])->assertFailed();
});
