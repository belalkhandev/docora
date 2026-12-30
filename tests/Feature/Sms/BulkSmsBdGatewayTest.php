<?php

use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Models\SmsLog;
use App\Modules\Sms\Services\SmsService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const SMS_ACCEPTED = ['response_code' => 202, 'success_message' => 'SMS Submitted Successfully', 'error_message' => ''];

beforeEach(function (): void {
    Http::preventStrayRequests();
    config(['docora.sms' => ['driver' => 'bulksmsbd', 'bulksmsbd' => ['key' => 'secret-key', 'sender' => '8809600000000']]]);
});

it('sends through bulksmsbd.net with the approved sender', function (): void {
    Http::fake(['bulksmsbd.net/api/smsapi' => Http::response(SMS_ACCEPTED)]);

    $log = app(SmsService::class)->sendNow('01711111111', SmsKind::Verification, 'আপনার কোড 123456');

    expect($log->refresh()->status)->toBe('sent');
    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://bulksmsbd.net/api/smsapi'
        && $request->method() === 'POST'
        && $request->data() === ['api_key' => 'secret-key', 'type' => 'text', 'number' => '8801711111111', 'senderid' => '8809600000000', 'message' => 'আপনার কোড 123456']);
});

it('marks a message failed when bulksmsbd.net refuses it with a 200 answer, and never stores the key', function (mixed $answer, string $reason): void {
    Http::fake(['*' => Http::response($answer)]);

    expect(fn () => app(SmsService::class)->sendNow('01711111111', SmsKind::Verification, 'Code'))->toThrow(RuntimeException::class);

    expect(SmsLog::query()->sole())->status->toBe('failed')->error->toContain($reason)->error->not->toContain('secret-key');
})->with([
    'no balance' => [['response_code' => 1007, 'error_message' => 'Balance Insufficient'], '1007'],
    'key in the error text' => [['response_code' => 1011, 'error_message' => 'user id not found in this secret-key key'], '1011'],
    'not json' => ['<html>Maintenance</html>', 'unexpected answer'],
]);

it('does not send while a setting is missing', function (string $setting, string $name): void {
    config(["docora.sms.bulksmsbd.{$setting}" => '']);

    expect(fn () => app(SmsService::class)->sendNow('01711111111', SmsKind::Verification, 'Code'))->toThrow(RuntimeException::class, "{$name} is empty.");
})->with([['key', 'BULKSMSBD_KEY'], ['sender', 'BULKSMSBD_SENDER']]);

it('shows the balance and sends a test sms from the command line', function (): void {
    Http::fake([
        'bulksmsbd.net/api/getBalanceApi' => Http::response(['response_code' => 202, 'balance' => '80.25']),
        'bulksmsbd.net/api/smsapi' => Http::response(SMS_ACCEPTED),
    ]);

    $this->artisan('sms:check')->expectsOutputToContain('80.25')->assertSuccessful();
    Http::assertSentCount(1);

    $this->artisan('sms:check', ['phone' => '+8801711111111'])->expectsOutputToContain('01711111111')->assertSuccessful();
    Http::assertSentCount(3);

    $this->artisan('sms:check', ['phone' => '12345'])->assertFailed();
});
