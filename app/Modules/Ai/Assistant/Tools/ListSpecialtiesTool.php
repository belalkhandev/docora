<?php

declare(strict_types=1);

namespace App\Modules\Ai\Assistant\Tools;

use App\Modules\Catalog\Services\CatalogService;

final readonly class ListSpecialtiesTool implements AssistantTool
{
    public function __construct(private CatalogService $catalog) {}

    public function name(): string
    {
        return 'list_specialties';
    }

    public function description(): string
    {
        return 'List every medical specialty on Docora with the number of doctors. Use it to learn valid specialty names before searching.';
    }

    public function parameters(): array
    {
        return ['type' => 'object', 'properties' => new \stdClass];
    }

    public function handle(array $arguments, ToolContext $context): ToolResult
    {
        return new ToolResult(['specialties' => array_map(
            fn ($specialty): array => ['slug' => $specialty->slug, 'name' => $specialty->name, 'doctors' => $specialty->doctors_count],
            $this->catalog->specialties(),
        )]);
    }
}
