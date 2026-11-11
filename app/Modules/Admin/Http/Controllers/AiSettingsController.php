<?php

declare(strict_types=1);

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Ai\Assistant\AiSettings;
use App\Modules\Ai\Assistant\Tools\ToolRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class AiSettingsController extends Controller
{
    public function __construct(private readonly AiSettings $settings) {}

    public function edit(ToolRegistry $tools): Response
    {
        return Inertia::render('Admin/Ai/Index', [
            'values' => $this->settings->all(),
            'voices' => AiSettings::VOICES,
            'configured' => $this->settings->configured(),
            'tools' => $tools->descriptors(),
            'endpoints' => [
                ['label' => 'MCP server (JSON-RPC)', 'url' => url('/api/v1/assistant/mcp')],
                ['label' => 'Chat', 'url' => url('/api/v1/assistant/chat')],
                ['label' => 'Tool list', 'url' => url('/api/v1/assistant/tools')],
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'voice' => ['required', Rule::in(array_keys(AiSettings::VOICES))],
            'assistant_name' => ['required', 'string', 'max:60'],
            'text_model' => ['required', 'string', 'max:100'],
            'live_model' => ['required', 'string', 'max:100'],
            'max_results' => ['required', 'integer', 'between:1,6'],
            'greeting_en' => ['required', 'string', 'max:400'],
            'greeting_bn' => ['required', 'string', 'max:400'],
        ]);

        $this->settings->update([
            ...$data,
            'max_results' => (int) $data['max_results'],
            'enabled' => $request->boolean('enabled'),
            'text_enabled' => $request->boolean('text_enabled'),
            'voice_enabled' => $request->boolean('voice_enabled'),
        ]);

        return back()->with('status', 'AI assistant settings saved.');
    }
}
