<?php

declare(strict_types=1);

namespace App\Modules\Ai\Http\Controllers\Api\V1;

use App\Modules\Ai\Assistant\AiSettings;
use App\Modules\Ai\Assistant\Tools\ToolContext;
use App\Modules\Ai\Assistant\Tools\ToolRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

/**
 * Minimal Model Context Protocol server (streamable HTTP, JSON-RPC 2.0, tools only) exposing the
 * same tools the in-app assistant uses, so any MCP client can search Docora.
 */
final class McpController extends Controller
{
    private const string PROTOCOL = '2025-03-26';

    public function __invoke(Request $request, ToolRegistry $tools, AiSettings $settings): JsonResponse|Response
    {
        if (! $settings->enabled()) {
            return response()->json(['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32000, 'message' => 'The assistant is switched off.']], 403);
        }

        $id = $request->input('id');
        $method = (string) $request->input('method', '');
        $params = (array) $request->input('params', []);

        if ($id === null && str_starts_with($method, 'notifications/')) {
            return response()->noContent(202);
        }

        $result = match ($method) {
            'initialize' => [
                'protocolVersion' => self::PROTOCOL,
                'capabilities' => ['tools' => new \stdClass],
                'serverInfo' => ['name' => 'docora', 'version' => '1.0.0'],
            ],
            'ping' => new \stdClass,
            'tools/list' => ['tools' => $tools->descriptors()],
            'tools/call' => $this->call($tools, $params, $request),
            default => null,
        };

        if ($result === null) {
            return $this->reply($id, error: ['code' => -32601, 'message' => "Method not found: {$method}"]);
        }

        return $this->reply($id, result: $result);
    }

    private function call(ToolRegistry $tools, array $params, Request $request): array
    {
        $name = (string) ($params['name'] ?? '');

        if (! $tools->has($name)) {
            return ['isError' => true, 'content' => [['type' => 'text', 'text' => "Unknown tool: {$name}"]]];
        }

        $locale = (string) $request->header('Accept-Language', config('docora.default_locale'));
        $locale = array_key_exists(substr($locale, 0, 2), config('docora.locales')) ? substr($locale, 0, 2) : (string) config('docora.default_locale');
        app()->setLocale($locale);

        $result = $tools->call($name, (array) ($params['arguments'] ?? []), new ToolContext(locale: $locale));

        return [
            'isError' => isset($result->data['error']),
            'content' => [['type' => 'text', 'text' => json_encode($result->data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]],
            'structuredContent' => $result->data,
        ];
    }

    private function reply(mixed $id, mixed $result = null, ?array $error = null): JsonResponse
    {
        return response()->json(array_filter(['jsonrpc' => '2.0', 'id' => $id, 'result' => $result, 'error' => $error], fn ($value): bool => $value !== null));
    }
}
