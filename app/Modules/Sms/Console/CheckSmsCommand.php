<?php

namespace App\Modules\Sms\Console;

use App\Modules\Sms\Services\AlphaSmsGateway;
use App\Modules\Sms\Support\SmsNumbers;
use Illuminate\Console\Command;
use Throwable;

final class CheckSmsCommand extends Command
{
    protected $signature = 'sms:check {phone? : Also send a test SMS to this number}';

    protected $description = 'Show the sms.net.bd balance and optionally send a test SMS';

    public function handle(AlphaSmsGateway $gateway): int
    {
        if (config('docora.sms.driver') !== 'alpha') {
            $this->warn('SMS_DRIVER is not "alpha", so Docora itself does not send through sms.net.bd yet.');
        }

        $phone = $this->argument('phone');
        $number = $phone === null ? null : SmsNumbers::normalize($phone);

        if ($phone !== null && $number === null) {
            $this->error('That is not a Bangladeshi mobile number.');

            return self::FAILURE;
        }

        try {
            $this->info('Balance: '.number_format($gateway->balance(), 2).' taka');

            if ($number !== null) {
                $gateway->send($number, config('app.name').' test SMS.');
                $this->info("Test SMS accepted for {$number}.");
            }
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
