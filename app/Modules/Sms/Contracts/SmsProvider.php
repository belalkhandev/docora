<?php

namespace App\Modules\Sms\Contracts;

use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;

/** An SMS company. Its request and its answer are apart, so two companies can be asked at the same moment. */
interface SmsProvider extends SmsGateway
{
    public function name(): string;

    public function request(PendingRequest $http, string $recipient, string $message, bool $masking = true): Response|PromiseInterface;

    /** Throws when the company did not accept the message. */
    public function accept(Response $answer): void;

    public function balance(): float;
}
