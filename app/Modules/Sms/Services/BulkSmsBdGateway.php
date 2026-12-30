<?php

namespace App\Modules\Sms\Services;

use App\Modules\Sms\Contracts\SmsProvider;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** BulkSMSBD (bulksmsbd.net). It answers 200 even when it refuses a request, and only the code 202 means accepted. */
final class BulkSmsBdGateway implements SmsProvider
{
    private const string URL = 'https://bulksmsbd.net/api';

    private const int ACCEPTED = 202;

    public function name(): string
    {
        return 'BulkSMSBD';
    }

    public function send(string $recipient, string $message, bool $masking = true): void
    {
        $this->accept($this->request(Http::createPendingRequest(), $recipient, $message, $masking));
    }

    /** The account has one sender ID, so masking makes no difference here. */
    public function request(PendingRequest $http, string $recipient, string $message, bool $masking = true): Response|PromiseInterface
    {
        $sender = trim((string) config('docora.sms.bulksmsbd.sender'));

        if ($sender === '') {
            throw new RuntimeException('BULKSMSBD_SENDER is empty.');
        }

        return $this->post($http, 'smsapi', [
            'type' => 'text',
            'number' => str_starts_with($recipient, '0') ? '88'.$recipient : ltrim($recipient, '+'),
            'senderid' => $sender,
            'message' => $message,
        ]);
    }

    public function accept(Response $answer): void
    {
        $body = $answer->throw()->json();

        if ((int) ($body['response_code'] ?? 0) !== self::ACCEPTED) {
            throw $this->refusal($body);
        }
    }

    public function balance(): float
    {
        $body = $this->post(Http::createPendingRequest(), 'getBalanceApi')->throw()->json();

        return is_array($body) && is_numeric($body['balance'] ?? null) ? (float) $body['balance'] : throw $this->refusal($body);
    }

    /** @param  array<string, string>  $fields */
    private function post(PendingRequest $http, string $path, array $fields = []): Response|PromiseInterface
    {
        if ($this->key() === '') {
            throw new RuntimeException('BULKSMSBD_KEY is empty.');
        }

        return $http->asForm()->acceptJson()->connectTimeout(5)->timeout(10)->post(self::URL.'/'.$path, ['api_key' => $this->key(), ...$fields]);
    }

    /** Its error text repeats the key, which must not reach the SMS history or a log. */
    private function refusal(mixed $body): RuntimeException
    {
        $code = is_array($body) ? ($body['response_code'] ?? 'no code') : 'no code';
        $text = is_array($body) ? (string) ($body['error_message'] ?? '') : '';

        return new RuntimeException(sprintf('bulksmsbd.net refused the request (%s): %s', $code, str_replace($this->key(), '***', $text) ?: 'unexpected answer'));
    }

    private function key(): string
    {
        return trim((string) config('docora.sms.bulksmsbd.key'));
    }
}
