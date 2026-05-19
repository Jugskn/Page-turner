<?php

namespace App\Services\AI\Providers;

use App\Services\AI\Contracts\AiProviderContract;
use App\Services\AI\DTO\AiResponse;
use Illuminate\Support\Facades\Http;

class GeminiProvider implements AiProviderContract
{
    public function name(): string
    {
        return 'gemini';
    }

    public function isAvailable(): bool
    {
        return filled(config('ai.providers.gemini.api_key'));
    }

    public function generate(string $prompt, array $options = []): AiResponse
    {
        $start = hrtime(true);
        $config = config('ai.providers.gemini');
        $model = $options['model'] ?? $config['model'];

        $response = Http::timeout(config('ai.timeout', 15))
            ->post(
                "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent",
                [
                    'contents' => [
                        ['parts' => [['text' => $prompt]]],
                    ],
                    'generationConfig' => [
                        'maxOutputTokens' => $options['max_tokens'] ?? $config['max_tokens'],
                        'temperature' => 0.4,
                    ],
                ],
                ['key' => $config['api_key']]
            )
            ->throw()
            ->json();

        $content = $response['candidates'][0]['content']['parts'][0]['text'] ?? '';
        $meta = $response['usageMetadata'] ?? [];

        return new AiResponse(
            content: trim($content),
            provider: $this->name(),
            inputTokens: (int) ($meta['promptTokenCount'] ?? 0),
            outputTokens: (int) ($meta['candidatesTokenCount'] ?? 0),
            responseTimeMs: (int) ((hrtime(true) - $start) / 1_000_000),
        );
    }
}
