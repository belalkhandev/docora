<?php

declare(strict_types=1);

namespace App\Modules\Ai\Assistant\Tools;

use App\Modules\Ai\Services\RuleBasedTriageEngine;
use App\Modules\Catalog\Models\Specialty;

final readonly class SuggestSpecialtyTool implements AssistantTool
{
    public function __construct(private RuleBasedTriageEngine $rules, private CatalogResolver $resolver) {}

    public function name(): string
    {
        return 'suggest_specialty';
    }

    public function description(): string
    {
        return 'Map a patient\'s described health problem to the most suitable specialty and flag emergencies. Pass the symptoms in English if you can. This is guidance only, never a diagnosis.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => ['symptoms' => ['type' => 'string', 'description' => 'The patient\'s problem in plain words.']],
            'required' => ['symptoms'],
        ];
    }

    public function handle(array $arguments, ToolContext $context): ToolResult
    {
        $symptoms = trim((string) ($arguments['symptoms'] ?? ''));

        if ($symptoms === '') {
            return ToolResult::error('missing_symptoms', 'Ask the patient what the problem is.');
        }

        $result = $this->rules->triage($symptoms, Specialty::query()->pluck('name')->all());
        $specialty = $this->resolver->specialty($result->specialty);

        return new ToolResult([
            'specialty' => $specialty?->name ?? $result->specialty,
            'specialty_slug' => $specialty?->slug,
            'summary' => $result->summary,
            'urgency' => $result->urgency,
            'advice' => $result->advice,
            'emergency_number' => $result->urgency === 'emergency' ? '999' : null,
        ]);
    }
}
