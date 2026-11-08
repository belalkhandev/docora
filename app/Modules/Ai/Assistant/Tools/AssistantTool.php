<?php

declare(strict_types=1);

namespace App\Modules\Ai\Assistant\Tools;

interface AssistantTool
{
    public function name(): string;

    public function description(): string;

    /** JSON Schema (lower-case types) of the arguments object. */
    public function parameters(): array;

    public function handle(array $arguments, ToolContext $context): ToolResult;
}
