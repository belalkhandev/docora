<?php

use App\Modules\Sms\Models\SmsLog;
use App\Modules\Sms\Services\PhoneOtpService;
use App\Modules\Sms\Support\OtpCode;

it('makes a code of four digits', function (): void {
    app()->detectEnvironment(fn (): string => 'production');

    expect(collect(range(1, 50))->map(fn (): string => OtpCode::generate())->unique()->count())->toBeGreaterThan(1)
        ->and(OtpCode::generate())->toMatch('/^\d{4}$/');
});

it('stops listening after five wrong codes, until a new code is sent', function (): void {
    $codes = app(PhoneOtpService::class);
    $codes->issue('01712345678', 'test', 'test');
    $check = fn (string $code): bool => $codes->check('01712345678', 'test', $code);

    expect(SmsLog::query()->value('body'))->toContain('code: 1234.');

    foreach (range(1, 4) as $try) {
        expect($check('0000'))->toBeFalse();
    }

    // A right code does not use up a try, so a booking that fails for another reason can be sent again.
    expect($check('1234'))->toBeTrue()->and($check('1234'))->toBeTrue()
        ->and($check('0000'))->toBeFalse()->and($check('1234'))->toBeFalse();

    $codes->issue('01712345678', 'test', 'test');

    expect($check('1234'))->toBeTrue();
});
