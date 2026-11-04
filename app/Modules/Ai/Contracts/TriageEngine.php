<?php

declare(strict_types=1);

namespace App\Modules\Ai\Contracts;

use App\Modules\Ai\Data\TriageResult;

interface TriageEngine
{
    public function triage(string $symptoms, array $specialties): ?TriageResult;
}
