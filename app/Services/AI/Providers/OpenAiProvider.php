<?php

namespace App\Services\AI\Providers;

use App\Services\AI\Contracts\AiProviderContract;
use App\Services\AI\DTO\AiResponse;
use OpenAI;

class OpenAiProvider implements AiProviderContract
{
    public function name(): string
    {
        return 'openai';
    }

    public function isAvailable(): bool
    {
        return filled(config('ai.providers.openai.api_key'));
    }

    public function generate(string $prompt, array $options = []): AiResponse
    {
        $start = hrtime(true);
        $config = config('ai.providers.openai');

        $client = OpenAI::client($config['api_key']);

        $result = $client->chat()->create([
            'model' => $options['model'] ?? $config['model'],
            'messages' => [
                ['role' => 'system', 'content' => 'You are a helpful bookstore assistant. Respond with valid JSON when asked.'],
                ['role' => 'user', 'content' => $prompt],
            ],
            'max_tokens' => $options['max_tokens'] ?? $config['max_tokens'],
            'temperature' => 0.4,
        ]);

        $content = $result->choices[0]->message->content ?? '';
        $usage = $result->usage;

        return new AiResponse(
            content: trim($content),
            provider: $this->name(),
            inputTokens: $usage->promptTokens ?? 0,
            outputTokens: $usage->completionTokens ?? 0,
            responseTimeMs: (int) ((hrtime(true) - $start) / 1_000_000),
        );
    }
}
