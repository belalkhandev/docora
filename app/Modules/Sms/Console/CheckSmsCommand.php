<?php

namespace App\Modules\Sms\Console;

use App\Modules\Sms\Contracts\SmsProvider;
use App\Modules\Sms\Services\AlphaSmsGateway;
use App\Modules\Sms\Services\BulkSmsBdGateway;
use App\Modules\Sms\Services\CompareSmsGateway;
use App\Modules\Sms\Support\SmsNumbers;
use Illuminate\Console\Command;
use Throwable;

final class CheckSmsCommand extends Command
{
    protected $signature = 'sms:check {phone? : Also send a test SMS to this number through every provider}';

    protected $description = 'Show the balance of each SMS provider and optionally send a test SMS through each';

    public function handle(AlphaSmsGateway $alpha, BulkSmsBdGateway $bulk): int
    {
        $this->line('SMS_DRIVER is "'.config('docora.sms.driver').'".');

        $phone = $this->argument('phone');
        $number = $phone === null ? null : SmsNumbers::normalize($phone);

        if ($phone !== null && $number === null) {
            $this->error('That is not a Bangladeshi mobile number.');

            return self::FAILURE;
        }

        $providers = filled(config('docora.sms.bulksmsbd.key')) ? [$alpha, $bulk] : [$alpha];
        $isFine = true;

        foreach ($providers as $provider) {
            $isFine = $this->showBalance($provider) && $isFine;
        }

        if ($number !== null) {
            foreach ((new CompareSmsGateway($providers))->results($number, config('app.name').' test SMS, sent '.now()->format('H:i:s').'.') as $name => $result) {
                $isFine = $result['accepted'] && $isFine;
                $result['accepted']
                    ? $this->info("{$name}: test SMS accepted for {$number} in {$result['ms']} ms.")
                    : $this->error("{$name}: {$result['error']}");
            }
        }

        return $isFine ? self::SUCCESS : self::FAILURE;
    }

    private function showBalance(SmsProvider $provider): bool
    {
        try {
            $this->info($provider->name().' balance: '.number_format($provider->balance(), 2).' taka');
        } catch (Throwable $exception) {
            $this->error($provider->name().': '.$exception->getMessage());

            return false;
        }

        return true;
    }
}
