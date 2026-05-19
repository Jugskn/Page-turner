<?php

namespace App\Services\AI\Providers;

use App\Services\AI\Contracts\AiProviderContract;
use App\Services\AI\DTO\AiResponse;
use Illuminate\Support\Facades\Http;

class OllamaProvider implements AiProviderContract
{
    public function name(): string
    {
        return 'ollama';
    }

    public function isAvailable(): bool
    {
        if (! config('ai.providers.ollama.enabled', true)) {
            return false;
        }

        try {
            $baseUrl = rtrim(config('ai.providers.ollama.base_url'), '/');

            return Http::timeout(3)->get("{$baseUrl}/api/tags")->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    public function generate(string $prompt, array $options = []): AiResponse
    {
        $start = hrtime(true);
        $config = config('ai.providers.ollama');
        $baseUrl = rtrim($config['base_url'], '/');

        $response = Http::timeout(config('ai.timeout', 15))
            ->post("{$baseUrl}/api/generate", [
                'model' => $options['model'] ?? $config['model'],
                'prompt' => $prompt,
                'stream' => false,
                'options' => [
                    'num_predict' => $options['max_tokens'] ?? $config['max_tokens'],
                    'temperature' => 0.4,
                ],
            ])
            ->throw()
            ->json();

        $content = $response['response'] ?? '';
        $evalCount = (int) ($response['eval_count'] ?? 0);
        $promptEval = (int) ($response['prompt_eval_count'] ?? 0);

        return new AiResponse(
            content: trim($content),
            provider: $this->name(),
            inputTokens: $promptEval,
            outputTokens: $evalCount,
            responseTimeMs: (int) ((hrtime(true) - $start) / 1_000_000),
        );
    }
}
