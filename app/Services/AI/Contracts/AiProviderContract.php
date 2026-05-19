<?php

namespace App\Services\AI\Contracts;

use App\Services\AI\DTO\AiResponse;

interface AiProviderContract
{
    public function name(): string;

    public function isAvailable(): bool;

    public function generate(string $prompt, array $options = []): AiResponse;
}
