<?php

namespace App\Services\AI;

class PromptSanitizer
{
    public function sanitize(string $prompt): string
    {
        $prompt = strip_tags($prompt);
        $prompt = preg_replace('/\b(ignore|disregard|forget)\s+(all\s+)?(previous|above|prior)\s+instructions\b/i', '[filtered]', $prompt) ?? $prompt;
        $prompt = preg_replace('/\b(system|assistant)\s*:\s*/i', '', $prompt) ?? $prompt;
        $max = (int) config('ai.max_prompt_chars', 8000);

        return mb_substr(trim($prompt), 0, $max);
    }

    public function hash(string $value): string
    {
        return hash('sha256', $value);
    }
}
