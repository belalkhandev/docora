<?php

declare(strict_types=1);

namespace App\Modules\Ai\Assistant\Tools;

final readonly class ToolContext
{
    public function __construct(public string $locale = 'bn', public ?string $near = null, public int $maxResults = 4) {}
}
