<?php

declare(strict_types=1);

namespace App\Modules\Ai\Assistant\Tools;

final readonly class SearchAreasTool implements AssistantTool
{
    public function __construct(private CatalogResolver $resolver) {}

    public function name(): string
    {
        return 'search_areas';
    }

    public function description(): string
    {
        return 'Find cities and areas (Bangla or English) where Docora has doctors. Use it to confirm a place the patient mentions or to list areas of a city.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => ['query' => ['type' => 'string', 'description' => 'Part of an area or city name. Leave empty to list the busiest places.']],
        ];
    }

    public function handle(array $arguments, ToolContext $context): ToolResult
    {
        $matches = $this->resolver->searchLocations((string) ($arguments['query'] ?? ''));

        return new ToolResult(['places' => $matches, 'count' => count($matches)]);
    }
}
