<?php

namespace App\Services\AI;

use App\Models\AiUsageLog;
use App\Services\AI\Contracts\AiProviderContract;
use App\Services\AI\DTO\AiResponse;
use App\Services\AI\Providers\GeminiProvider;
use App\Services\AI\Providers\OllamaProvider;
use App\Services\AI\Providers\OpenAiProvider;
use Illuminate\Support\Facades\Log;

class AIServiceManager
{
    /** @var array<string, AiProviderContract> */
    protected array $providers;

    public function __construct(
        protected PromptSanitizer $sanitizer,
    ) {
        $this->providers = [
            'openai' => new OpenAiProvider,
            'gemini' => new GeminiProvider,
            'ollama' => new OllamaProvider,
        ];
    }

    public function provider(string $name): ?AiProviderContract
    {
        return $this->providers[$name] ?? null;
    }

    public function isAvailable(string $provider): bool
    {
        return $this->provider($provider)?->isAvailable() ?? false;
    }

    public function estimateCost(string $provider, int $inputTokens, int $outputTokens): float
    {
        $rates = config("ai.cost_per_1k_tokens.{$provider}", ['input' => 0, 'output' => 0]);

        return round(
            ($inputTokens / 1000) * $rates['input'] + ($outputTokens / 1000) * $rates['output'],
            6
        );
    }

    public function generate(string $feature, string $prompt, array $options = []): AiResponse
    {
        $providerName = $options['provider'] ?? config('ai.default_provider');
        $chain = config("ai.features.{$feature}", config('ai.fallback_chain'));

        if (! in_array($providerName, $chain, true)) {
            $providerName = $chain[0];
        }

        return $this->generateWithFallback($feature, $prompt, $chain, array_merge($options, [
            'start_provider' => $providerName,
        ]));
    }

    public function generateWithFallback(string $feature, string $prompt, ?array $chain = null, array $options = []): AiResponse
    {
        $prompt = $this->sanitizer->sanitize($prompt);
        $promptHash = $this->sanitizer->hash($prompt);
        $chain = $chain ?? config('ai.fallback_chain', []);
        $start = $options['start_provider'] ?? null;
        $started = $start === null;

        $lastException = null;
        $attempts = 0;
        $maxRetries = config('ai.max_retries', 2);

        foreach ($chain as $providerName) {
            if ($start !== null && ! $started) {
                if ($providerName === $start) {
                    $started = true;
                } else {
                    continue;
                }
            }

            $provider = $this->provider($providerName);

            if (! $provider || ! $provider->isAvailable()) {
                continue;
            }

            for ($try = 0; $try <= $maxRetries; $try++) {
                $attempts++;

                try {
                    $response = $provider->generate($prompt, $options);
                    $response = new AiResponse(
                        content: $response->content,
                        provider: $response->provider,
                        inputTokens: $response->inputTokens,
                        outputTokens: $response->outputTokens,
                        responseTimeMs: $response->responseTimeMs,
                        usedFallback: $providerName !== ($chain[0] ?? $providerName),
                    );

                    $this->logUsage(
                        feature: $feature,
                        response: $response,
                        promptHash: $promptHash,
                        success: true,
                        userId: $options['user_id'] ?? null,
                        fallback: $response->usedFallback,
                    );

                    return $response;
                } catch (\Throwable $e) {
                    $lastException = $e;
                    Log::warning('AI provider attempt failed', [
                        'provider' => $providerName,
                        'feature' => $feature,
                        'attempt' => $try + 1,
                        'message' => $e->getMessage(),
                    ]);

                    if ($try >= $maxRetries) {
                        break;
                    }
                }
            }

            if (! config('ai.fallback_enabled', true)) {
                break;
            }
        }

        $this->logUsage(
            feature: $feature,
            response: new AiResponse('', 'none'),
            promptHash: $promptHash,
            success: false,
            userId: $options['user_id'] ?? null,
            fallback: true,
            error: $lastException?->getMessage() ?? 'All providers unavailable',
        );

        throw new \RuntimeException(
            config('ai.graceful_message'),
            previous: $lastException
        );
    }

    protected function logUsage(
        string $feature,
        AiResponse $response,
        string $promptHash,
        bool $success,
        ?int $userId = null,
        bool $fallback = false,
        ?string $error = null,
    ): void {
        $outputHash = $response->content !== ''
            ? $this->sanitizer->hash($response->content)
            : null;

        AiUsageLog::create([
            'user_id' => $userId,
            'feature' => $feature,
            'provider' => $response->provider,
            'prompt_hash' => $promptHash,
            'output_hash' => $outputHash,
            'input_tokens' => $response->inputTokens,
            'output_tokens' => $response->outputTokens,
            'estimated_cost_usd' => $this->estimateCost($response->provider, $response->inputTokens, $response->outputTokens),
            'response_time_ms' => $response->responseTimeMs,
            'used_fallback' => $fallback,
            'success' => $success,
            'error_message' => $error,
        ]);
    }
}
