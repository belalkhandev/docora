<?php

declare(strict_types=1);

namespace App\Modules\Ai\Http\Controllers\Api\V1;

use App\Modules\Ai\Data\SymptomInputData;
use App\Modules\Ai\Services\SymptomTriageService;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;

final class AiController extends ApiController
{
    public function symptoms(SymptomInputData $input, SymptomTriageService $triage): JsonResponse
    {
        return $this->ok($triage->suggest($input));
    }
}
