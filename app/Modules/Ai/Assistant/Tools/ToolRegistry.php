<?php

declare(strict_types=1);

namespace App\Modules\Ai\Assistant\Tools;

use Throwable;

/**
 * The assistant's tool belt. The same tools back text chat, Gemini Live voice and the MCP endpoint.
 */
final class ToolRegistry
{
    /** @var array<string, AssistantTool> */
    private array $tools = [];

    public function __construct(
        ListSpecialtiesTool $specialties,
        SuggestSpecialtyTool $suggest,
        SearchAreasTool $areas,
        SearchDoctorsTool $search,
        GetDoctorTool $doctor,
        CheckAvailabilityTool $availability,
        NavigateTool $navigate,
    ) {
        foreach ([$specialties, $suggest, $areas, $search, $doctor, $availability, $navigate] as $tool) {
            $this->tools[$tool->name()] = $tool;
        }
    }

    /** @return list<string> */
    public function names(): array
    {
        return array_keys($this->tools);
    }

    public function has(string $name): bool
    {
        return isset($this->tools[$name]);
    }

    /** MCP tool descriptors (name, description, inputSchema). */
    public function descriptors(): array
    {
        return array_values(array_map(fn (AssistantTool $tool): array => [
            'name' => $tool->name(),
            'description' => $tool->description(),
            'inputSchema' => $tool->parameters(),
        ], $this->tools));
    }

    /** Gemini function declarations (upper-case schema types). */
    public function declarations(): array
    {
        return array_values(array_map(function (AssistantTool $tool): array {
            $parameters = $tool->parameters();
            $declaration = ['name' => $tool->name(), 'description' => $tool->description()];

            if ((array) ($parameters['properties'] ?? []) !== []) {
                $declaration['parameters'] = $this->geminiSchema($parameters);
            }

            return $declaration;
        }, $this->tools));
    }

    public function call(string $name, array $arguments, ToolContext $context): ToolResult
    {
        if (! isset($this->tools[$name])) {
            return ToolResult::error('unknown_tool', "There is no tool called {$name}.");
        }

        try {
            return $this->tools[$name]->handle($arguments, $context);
        } catch (Throwable $exception) {
            report($exception);

            return ToolResult::error('tool_failed', 'The tool could not complete. Tell the patient and offer another way.');
        }
    }

    private function geminiSchema(array $schema): array
    {
        $out = ['type' => strtoupper((string) $schema['type'])];

        foreach (['description', 'enum', 'required'] as $key) {
            if (isset($schema[$key])) {
                $out[$key] = $schema[$key];
            }
        }

        if (isset($schema['properties'])) {
            $out['properties'] = array_map($this->geminiSchema(...), (array) $schema['properties']);
        }

        return $out;
    }
}
