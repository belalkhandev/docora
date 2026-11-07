<?php

declare(strict_types=1);

namespace App\Modules\Ai\Assistant\Tools;

/**
 * What a tool returns: `data` goes back to the model, `cards` and `actions` go to the chat UI.
 */
final readonly class ToolResult
{
    /**
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>  $cards
     * @param  list<array<string, mixed>>  $actions
     */
    public function __construct(public array $data, public array $cards = [], public array $actions = []) {}

    public static function error(string $code, string $message): self
    {
        return new self(['error' => $code, 'message' => $message]);
    }

    /** @return array{result: array<string, mixed>, cards: list<array<string, mixed>>, actions: list<array<string, mixed>>} */
    public function toArray(): array
    {
        return ['result' => $this->data, 'cards' => $this->cards, 'actions' => $this->actions];
    }
}
