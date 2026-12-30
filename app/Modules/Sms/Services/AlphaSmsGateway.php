<?php

namespace App\Modules\Sms\Services;

use App\Modules\Sms\Contracts\SmsProvider;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Alpha SMS (sms.net.bd). It answers 200 even when it refuses a request, so only the error code in the body counts. */
final class AlphaSmsGateway implements SmsProvider
{
    private const string URL = 'https://api.sms.net.bd';

    public function name(): string
    {
        return 'Alpha';
    }

    public function send(string $recipient, string $message, bool $masking = true): void
    {
        $this->accept($this->request(Http::createPendingRequest(), $recipient, $message, $masking));
    }

    public function request(PendingRequest $http, string $recipient, string $message, bool $masking = true): Response|PromiseInterface
    {
        return $this->post($http, 'sendsms', array_filter([
            'msg' => $message,
            'to' => $recipient,
            'sender_id' => $masking ? config('docora.sms.sender') : config('docora.sms.non_masking_sender'),
        ], fn (mixed $value): bool => $value !== null && $value !== ''));
    }

    public function accept(Response $answer): void
    {
        $this->data($answer);
    }

    public function balance(): float
    {
        return (float) ($this->data($this->post(Http::createPendingRequest(), 'user/balance/'))['balance'] ?? throw new RuntimeException('sms.net.bd did not return a balance.'));
    }

    /**
     * The key goes in the body, never the address, so it cannot end up in an error message or a log.
     *
     * @param  array<string, string>  $fields
     */
    private function post(PendingRequest $http, string $path, array $fields = []): Response|PromiseInterface
    {
        $key = trim((string) config('docora.sms.key'));

        if ($key === '') {
            throw new RuntimeException('SMS_KEY is empty.');
        }

        return $http->asForm()
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(10)
            ->post(rtrim((string) (config('docora.sms.url') ?: self::URL), '/').'/'.$path, ['api_key' => $key, ...$fields]);
    }

    /** @return array<string, mixed> */
    private function data(Response $response): array
    {
        $answer = $response->throw()->json();
        $error = is_array($answer) ? ($answer['error'] ?? null) : null;

        if (! is_numeric($error) || (int) $error !== 0) {
            throw new RuntimeException(sprintf('sms.net.bd refused the request (%s): %s', $error ?? 'no code', $answer['msg'] ?? 'unexpected answer'));
        }

        return is_array($answer['data'] ?? null) ? $answer['data'] : [];
    }
}
