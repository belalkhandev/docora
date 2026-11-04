<?php

declare(strict_types=1);

namespace App\Modules\Ai\Http\Controllers\Web;

use App\Modules\Ai\Data\SymptomInputData;
use App\Modules\Ai\Services\SymptomTriageService;
use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class AiAssistantController extends Controller
{
    public function show(SeoBuilder $seo): View
    {
        $seo->title(ui('ai.eyebrow'))->description(ui('ai.description'));

        return view('ai::assistant');
    }

    public function check(SymptomInputData $input, SymptomTriageService $triage): JsonResponse
    {
        $suggestion = $triage->suggest($input);

        return response()->json([
            'html' => view('ai::exchange', ['question' => $input->symptoms, 'suggestion' => $suggestion])->render(),
        ]);
    }
}
