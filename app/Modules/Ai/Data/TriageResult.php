<?php

declare(strict_types=1);

namespace App\Modules\Ai\Data;

final readonly class TriageResult
{
    public const array URGENCIES = ['routine', 'soon', 'emergency'];

    public function __construct(
        public string $specialty,
        public string $summary,
        public string $urgency,
        public array $advice,
        public string $source,
    ) {}
}
