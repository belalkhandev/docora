<?php

use App\Modules\Sms\Contracts\SmsGateway;
use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Models\SmsLog;
use App\Modules\Sms\Services\SmsService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const ALPHA_YES = ['error' => 0, 'data' => ['request_id' => 1]];
const BULK_YES = ['response_code' => 202, 'success_message' => 'SMS Submitted Successfully', 'error_message' => ''];

beforeEach(function (): void {
    Http::preventStrayRequests();
    config(['docora.sms' => [
        'driver' => 'compare', 'url' => '', 'key' => 'alpha-key', 'sender' => '', 'non_masking_sender' => null,
        'bulksmsbd' => ['key' => 'bulk-key', 'sender' => '8809600000000'],
    ]]);
});

function answers(mixed $alpha, mixed $bulk): void
{
    Http::fake(['api.sms.net.bd/sendsms' => $alpha, 'bulksmsbd.net/api/smsapi' => $bulk]);
}

it('sends through bulksmsbd.net alone, without a name in the text', function (): void {
    config(['docora.sms.driver' => 'bulksmsbd']);
    Http::fake(['bulksmsbd.net/api/smsapi' => Http::response(BULK_YES)]);

    app(SmsGateway::class)->send('01711111111', 'আপনার কোড 123456');

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://bulksmsbd.net/api/smsapi'
        && $request->method() === 'POST'
        && $request->data() === ['api_key' => 'bulk-key', 'type' => 'text', 'number' => '8801711111111', 'senderid' => '8809600000000', 'message' => 'আপনার কোড 123456']);
});

it('sends one message through both providers with the name of each', function (): void {
    answers(Http::response(ALPHA_YES), Http::response(BULK_YES));

    $log = app(SmsService::class)->sendNow('01711111111', SmsKind::Verification, 'Code 123456');

    expect($log->refresh())->status->toBe('sent')->body->toBe('Code 123456');
    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request): bool => ($request['msg'] ?? '') === '[Alpha] Code 123456');
    Http::assertSent(fn (Request $request): bool => ($request['message'] ?? '') === '[BulkSMSBD] Code 123456');
});

it('counts the message as sent when only one provider accepts it', function (Closure $alpha, Closure $bulk): void {
    answers($alpha(), $bulk());

    expect(app(SmsService::class)->sendNow('01711111111', SmsKind::Verification, 'Code')->refresh()->status)->toBe('sent');
})->with([
    'bulksmsbd refuses' => [fn () => Http::response(ALPHA_YES), fn () => Http::response(['response_code' => 1007])],
    'alpha refuses' => [fn () => Http::response(['error' => 417]), fn () => Http::response(BULK_YES)],
    'alpha is down' => [fn () => Http::failedConnection(), fn () => Http::response(BULK_YES)],
]);

it('still sends through alpha while bulksmsbd is not set up', function (): void {
    config(['docora.sms.bulksmsbd' => ['key' => '', 'sender' => '']]);
    answers(Http::response(ALPHA_YES), Http::response(BULK_YES));

    expect(app(SmsService::class)->sendNow('01711111111', SmsKind::Verification, 'Code')->refresh()->status)->toBe('sent');
    Http::assertSentCount(1);
});

it('fails when both refuse, and never stores a key', function (): void {
    answers(Http::response(['error' => 417, 'msg' => 'Insufficient balance']), Http::response(['response_code' => 1011, 'error_message' => 'user id not found in this bulk-key key']));

    expect(fn () => app(SmsService::class)->sendNow('01711111111', SmsKind::Verification, 'Code'))->toThrow(RuntimeException::class);
    expect(SmsLog::query()->sole())->status->toBe('failed')->error->toContain('417')->error->toContain('1011')->error->not->toContain('bulk-key');
});

it('shows both balances and tests both providers from the command line', function (): void {
    Http::fake([
        'api.sms.net.bd/user/balance/' => Http::response(['error' => 0, 'data' => ['balance' => '125.5000']]),
        'bulksmsbd.net/api/getBalanceApi' => Http::response(['response_code' => 202, 'balance' => '80.25']),
        'api.sms.net.bd/sendsms' => Http::response(ALPHA_YES),
        'bulksmsbd.net/api/smsapi' => Http::response(['response_code' => 1032, 'error_message' => 'ip Not whitelisted']),
    ]);

    $this->artisan('sms:check')->expectsOutputToContain('125.50')->expectsOutputToContain('80.25')->assertSuccessful();
    $this->artisan('sms:check', ['phone' => '01711111111'])->expectsOutputToContain('Alpha: test SMS accepted')->expectsOutputToContain('1032')->assertFailed();
});
