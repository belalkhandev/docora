<?php

declare(strict_types=1);

namespace App\Modules\Ai\Assistant;

use App\Modules\Ai\Assistant\Tools\ToolContext;
use App\Modules\Ai\Assistant\Tools\ToolRegistry;

/**
 * Runs one chat turn: the model may call tools several times before it answers.
 */
final readonly class AssistantChatService
{
    private const int MAX_ROUNDS = 6;

    public function __construct(
        private GeminiClient $gemini,
        private ToolRegistry $tools,
        private AiSettings $settings,
    ) {}

    /**
     * @param  list<array{role: string, text: string}>  $messages
     * @return array{reply: string, cards: list<array<string, mixed>>, actions: list<array<string, mixed>>}
     */
    public function reply(array $messages, ToolContext $context): array
    {
        $contents = $this->contents($messages);
        $cards = [];
        $actions = [];
        $reply = '';

        for ($round = 0; $round < self::MAX_ROUNDS; $round++) {
            $response = $this->gemini->generate((string) $this->settings->get('text_model'), [
                'systemInstruction' => ['parts' => [['text' => AssistantPrompt::system($context->locale, (string) $this->settings->get('assistant_name'))]]],
                'contents' => $contents,
                'tools' => [['functionDeclarations' => $this->tools->declarations()]],
                'generationConfig' => ['temperature' => 0.4],
            ]);

            $parts = $response['candidates'][0]['content']['parts'] ?? [];
            $calls = array_values(array_filter($parts, fn (array $part): bool => isset($part['functionCall'])));

            if ($calls === []) {
                $reply = trim(implode('', array_map(fn (array $part): string => (string) ($part['text'] ?? ''), array_filter($parts, fn (array $part): bool => empty($part['thought'])))));

                break;
            }

            $contents[] = ['role' => 'model', 'parts' => $parts];
            $answers = [];

            foreach ($calls as $part) {
                $name = (string) $part['functionCall']['name'];
                $result = $this->tools->call($name, (array) ($part['functionCall']['args'] ?? []), $context);

                foreach ($result->cards as $card) {
                    $cards[$card['slug']] = $card;
                }

                array_push($actions, ...$result->actions);
                $answers[] = ['functionResponse' => ['name' => $name, 'response' => ['result' => $result->data]]];
            }

            $contents[] = ['role' => 'user', 'parts' => $answers];
        }

        return [
            'reply' => $reply !== '' ? $reply : ($context->locale === 'bn' ? 'দুঃখিত, আমি এখন উত্তর দিতে পারছি না। আবার চেষ্টা করুন।' : 'Sorry, I could not answer that. Please try again.'),
            'cards' => array_values($cards),
            'actions' => $actions,
        ];
    }

    /** @return list<array{role: string, parts: list<array{text: string}>}> */
    private function contents(array $messages): array
    {
        $contents = [];

        foreach (array_slice($messages, -20) as $message) {
            $role = $message['role'] === 'assistant' ? 'model' : 'user';

            if ($contents === [] && $role === 'model') {
                continue;
            }

            $contents[] = ['role' => $role, 'parts' => [['text' => $message['text']]]];
        }

        return $contents;
    }
}
