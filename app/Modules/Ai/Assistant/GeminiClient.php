<?php

declare(strict_types=1);

namespace App\Modules\Ai\Assistant;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Thin REST client for the Gemini API (text with function calling, and Live API ephemeral tokens).
 */
final class GeminiClient
{
    public function configured(): bool
    {
        return (string) config('docora.ai.gemini.key') !== '';
    }

    /** @return array<string, mixed> */
    public function generate(string $model, array $payload): array
    {
        try {
            return $this->http()->post("/v1beta/models/{$model}:generateContent", $payload)->throw()->json();
        } catch (Throwable $exception) {
            throw new GeminiException('Gemini request failed: '.$exception->getMessage(), previous: $exception);
        }
    }

    /**
     * A single-use, short-lived token the browser can open a Gemini Live session with,
     * so the real API key never reaches the client.
     */
    public function liveToken(): string
    {
        try {
            $token = $this->http()->post('/v1alpha/auth_tokens', [
                'uses' => 1,
                'expireTime' => now()->addMinutes(30)->utc()->toIso8601ZuluString(),
                'newSessionExpireTime' => now()->addMinutes(2)->utc()->toIso8601ZuluString(),
            ])->throw()->json('name');
        } catch (Throwable $exception) {
            throw new GeminiException('Could not create a Gemini Live token: '.$exception->getMessage(), previous: $exception);
        }

        if (! is_string($token) || $token === '') {
            throw new GeminiException('Gemini did not return a Live token.');
        }

        return $token;
    }

    private function http(): PendingRequest
    {
        if (! $this->configured()) {
            throw new GeminiException('GEMINI_API_KEY is not set.');
        }

        return Http::baseUrl((string) config('docora.ai.gemini.base_url'))
            ->withHeaders(['x-goog-api-key' => (string) config('docora.ai.gemini.key')])
            ->acceptJson()
            ->timeout(40);
    }
}
