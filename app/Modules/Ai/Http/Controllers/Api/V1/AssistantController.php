<?php

declare(strict_types=1);

namespace App\Modules\Ai\Http\Controllers\Api\V1;

use App\Modules\Ai\Assistant\AiSettings;
use App\Modules\Ai\Assistant\AssistantChatService;
use App\Modules\Ai\Assistant\AssistantPrompt;
use App\Modules\Ai\Assistant\GeminiClient;
use App\Modules\Ai\Assistant\GeminiException;
use App\Modules\Ai\Assistant\Tools\ToolContext;
use App\Modules\Ai\Assistant\Tools\ToolRegistry;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AssistantController extends ApiController
{
    public function __construct(private readonly AiSettings $settings) {}

    public function config(Request $request): JsonResponse
    {
        return $this->ok($this->settings->publicConfig($this->locale($request)));
    }

    public function chat(Request $request, AssistantChatService $chat): JsonResponse
    {
        if (! $this->settings->textEnabled()) {
            return response()->json(['message' => 'The text assistant is switched off.'], 403);
        }

        $data = $request->validate([
            'messages' => ['required', 'array', 'min:1', 'max:40'],
            'messages.*.role' => ['required', 'in:user,assistant'],
            'messages.*.text' => ['required', 'string', 'max:2000'],
            'locale' => ['nullable', 'string', 'max:5'],
        ]);

        try {
            return $this->ok($chat->reply($data['messages'], $this->context($request)));
        } catch (GeminiException $exception) {
            report($exception);

            return response()->json(['message' => 'The assistant is unavailable right now. Please try again shortly.'], 503);
        }
    }

    public function tools(ToolRegistry $tools): JsonResponse
    {
        return $this->ok(['tools' => $tools->descriptors()]);
    }

    public function callTool(Request $request, ToolRegistry $tools): JsonResponse
    {
        if (! $this->settings->enabled()) {
            return response()->json(['message' => 'The assistant is switched off.'], 403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'arguments' => ['nullable', 'array'],
            'locale' => ['nullable', 'string', 'max:5'],
        ]);

        return $this->ok($tools->call($data['name'], $data['arguments'] ?? [], $this->context($request))->toArray());
    }

    public function liveToken(Request $request, GeminiClient $gemini, ToolRegistry $tools): JsonResponse
    {
        if (! $this->settings->voiceEnabled()) {
            return response()->json(['message' => 'Voice is switched off.'], 403);
        }

        try {
            $token = $gemini->liveToken();
        } catch (GeminiException $exception) {
            report($exception);

            return response()->json(['message' => 'Voice is unavailable right now. Please use text instead.'], 503);
        }

        $locale = $this->locale($request);
        $all = $this->settings->all();

        return $this->ok([
            'token' => $token,
            'model' => $all['live_model'],
            'voice' => $all['voice'],
            'system_instruction' => AssistantPrompt::system($locale, (string) $all['assistant_name']),
            'tools' => $tools->declarations(),
        ]);
    }

    private function locale(Request $request): string
    {
        $locale = (string) $request->input('locale', $request->query('locale', app()->getLocale()));

        return array_key_exists($locale, config('docora.locales')) ? $locale : (string) config('docora.default_locale');
    }

    private function context(Request $request): ToolContext
    {
        $locale = $this->locale($request);
        app()->setLocale($locale);

        $near = (string) $request->cookie('mp_near', '');

        return new ToolContext(
            locale: $locale,
            near: preg_match('/^-?\d{1,2}(\.\d+)?,-?\d{1,3}(\.\d+)?$/', $near) === 1 ? $near : null,
            maxResults: (int) $this->settings->get('max_results'),
        );
    }
}
