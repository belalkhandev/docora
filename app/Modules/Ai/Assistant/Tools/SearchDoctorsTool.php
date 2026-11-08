<?php

declare(strict_types=1);

namespace App\Modules\Ai\Assistant\Tools;

use App\Modules\Doctors\Data\DoctorSearchData;
use App\Modules\Doctors\Services\DoctorDirectoryService;

final readonly class SearchDoctorsTool implements AssistantTool
{
    public function __construct(private DoctorDirectoryService $directory, private CatalogResolver $resolver) {}

    public function name(): string
    {
        return 'search_doctors';
    }

    public function description(): string
    {
        return 'Search published doctors by specialty, location (area or city) and/or name. Returns doctor cards the patient sees in the chat. Always use this instead of guessing who is available.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'specialty' => ['type' => 'string', 'description' => 'Specialty name or slug, e.g. Cardiology or হৃদরোগ.'],
                'location' => ['type' => 'string', 'description' => 'Area or city name in Bangla or English, e.g. Dhanmondi or ঢাকা.'],
                'name' => ['type' => 'string', 'description' => 'Doctor name or keyword.'],
                'sort' => ['type' => 'string', 'enum' => ['rating', 'experience', 'fee', 'distance'], 'description' => 'Ordering. Use distance only when the patient shared their location.'],
                'near_me' => ['type' => 'boolean', 'description' => 'True to rank by distance from the patient\'s shared location.'],
                'limit' => ['type' => 'integer', 'description' => 'How many doctors to return (1-6).'],
            ],
        ];
    }

    public function handle(array $arguments, ToolContext $context): ToolResult
    {
        $filters = new DoctorSearchData(per_page: max(1, min(6, (int) ($arguments['limit'] ?? $context->maxResults))));
        $notes = [];

        if (($specialty = trim((string) ($arguments['specialty'] ?? ''))) !== '') {
            $found = $this->resolver->specialty($specialty);

            if ($found === null) {
                return ToolResult::error('specialty_not_found', "No specialty matches '{$specialty}'. Call list_specialties and pick a valid one.");
            }

            $filters->specialty = $found->slug;
            $notes['specialty'] = $found->name;
        }

        if (($location = trim((string) ($arguments['location'] ?? ''))) !== '') {
            $place = $this->resolver->location($location);

            if ($place === null) {
                return ToolResult::error('location_not_found', "No area or city matches '{$location}'. Call search_areas to find the right place.");
            }

            $place['type'] === 'area' ? $filters->area = $place['slug'] : $filters->city = $place['slug'];
            $notes['location'] = $place['type'] === 'area' ? "{$place['name']}, {$place['city']}" : $place['name'];
        }

        if (($name = trim((string) ($arguments['name'] ?? ''))) !== '') {
            $filters->q = $name;
        }

        if (! empty($arguments['near_me']) && $context->near !== null) {
            $filters->near = $context->near;
            $filters->sort = 'distance';
        } elseif (in_array($arguments['sort'] ?? null, DoctorSearchData::SORTS, true) && ($arguments['sort'] !== 'distance' || $context->near !== null)) {
            $filters->sort = $arguments['sort'];
            $filters->near = $arguments['sort'] === 'distance' ? $context->near : null;
        }

        $page = $this->directory->search($filters);
        $cards = array_map(DoctorCard::from(...), $page->items());

        return new ToolResult(
            [
                'filters' => $notes,
                'total_matches' => $page->total(),
                'doctors' => $cards,
                'hint' => $cards === [] ? 'No doctor matched. Offer to widen the area or try a related specialty.' : null,
            ],
            cards: $cards,
        );
    }
}
