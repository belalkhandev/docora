<?php

namespace App\Modules\Sms\Services;

use App\Modules\Sms\Contracts\SmsGateway;
use App\Modules\Sms\Contracts\SmsProvider;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * For a test only: every SMS goes out through all providers at the same moment, with the provider's name in front, to see on a
 * phone which arrives first. One provider accepting it is enough, so a retry never sends it twice through the same one.
 */
final readonly class CompareSmsGateway implements SmsGateway
{
    /** @param  list<SmsProvider>  $providers */
    public function __construct(private array $providers) {}

    public function send(string $recipient, string $message, bool $masking = true): void
    {
        $results = $this->results($recipient, $message, $masking);

        // A warning, because the live log leaves out anything lower.
        Log::warning('SMS provider comparison', $results);

        if (! in_array(true, array_column($results, 'accepted'), true)) {
            throw new RuntimeException(implode(' | ', array_column($results, 'error')));
        }
    }

    /** @return array<string, array{accepted: bool, ms: int|null, error: string|null}> */
    public function results(string $recipient, string $message, bool $masking = true): array
    {
        $answers = [];

        $sent = Http::pool(function (Pool $pool) use ($recipient, $message, $masking, &$answers): void {
            foreach ($this->providers as $provider) {
                try {
                    $provider->request($pool->as($provider->name()), $recipient, "[{$provider->name()}] {$message}", $masking);
                } catch (Throwable $exception) {
                    $answers[$provider->name()] = $exception;
                }
            }
        });

        $results = [];

        foreach ($this->providers as $provider) {
            $results[$provider->name()] = $this->result($provider, $answers[$provider->name()] ?? $sent[$provider->name()] ?? null);
        }

        return $results;
    }

    /** @return array{accepted: bool, ms: int|null, error: string|null} */
    private function result(SmsProvider $provider, mixed $answer): array
    {
        $ms = $answer instanceof Response ? (int) round(($answer->handlerStats()['total_time'] ?? 0) * 1000) : null;

        try {
            $answer instanceof Response ? $provider->accept($answer) : throw ($answer instanceof Throwable ? $answer : new RuntimeException('No answer.'));
        } catch (Throwable $exception) {
            return ['accepted' => false, 'ms' => $ms, 'error' => $exception->getMessage()];
        }

        return ['accepted' => true, 'ms' => $ms, 'error' => null];
    }
}
