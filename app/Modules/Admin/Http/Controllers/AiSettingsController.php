<?php

declare(strict_types=1);

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Ai\Assistant\AiSettings;
use App\Modules\Ai\Assistant\Tools\ToolRegistry;
use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class AiSettingsController extends Controller
{
    public function __construct(private readonly AiSettings $settings) {}

    public function edit(SeoBuilder $seo, ToolRegistry $tools): View
    {
        $seo->title('AI assistant')->noindex();

        return view('admin::ai', [
            'values' => $this->settings->all(),
            'voices' => AiSettings::VOICES,
            'configured' => $this->settings->configured(),
            'tools' => $tools->descriptors(),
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
