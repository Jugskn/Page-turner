<?php

namespace App\Services\AI\DTO;

readonly class AiResponse
{
    public function __construct(
        public string $content,
        public string $provider,
        public int $inputTokens = 0,
        public int $outputTokens = 0,
        public int $responseTimeMs = 0,
        public bool $usedFallback = false,
    ) {}

    public function totalTokens(): int
    {
        return $this->inputTokens + $this->outputTokens;
    }
}
