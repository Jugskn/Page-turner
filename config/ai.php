<?php

return [

    'default_provider' => env('AI_DEFAULT_PROVIDER', 'openai'),

    'fallback_enabled' => filter_var(env('AI_FALLBACK_ENABLED', true), FILTER_VALIDATE_BOOLEAN),

    'fallback_chain' => ['openai', 'gemini', 'ollama'],

    'timeout' => (int) env('AI_TIMEOUT', 15),

    'max_retries' => (int) env('AI_MAX_RETRIES', 2),

    'max_prompt_chars' => (int) env('AI_MAX_PROMPT_CHARS', 8000),

    'features' => [
        'recommendations' => ['openai', 'gemini', 'ollama'],
        'review_summary' => ['openai', 'gemini', 'ollama'],
    ],

    'providers' => [
        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
            'max_tokens' => (int) env('OPENAI_MAX_TOKENS', 800),
        ],
        'gemini' => [
            'api_key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL', 'gemini-1.5-flash'),
            'max_tokens' => (int) env('GEMINI_MAX_TOKENS', 800),
        ],
        'ollama' => [
            'enabled' => filter_var(env('OLLAMA_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
            'base_url' => env('OLLAMA_BASE_URL', 'http://127.0.0.1:11434'),
            'model' => env('OLLAMA_MODEL', 'llama3.2'),
            'max_tokens' => (int) env('OLLAMA_MAX_TOKENS', 800),
        ],
    ],

    'cost_per_1k_tokens' => [
        'openai' => [
            'input' => (float) env('AI_COST_OPENAI_INPUT', 0.00015),
            'output' => (float) env('AI_COST_OPENAI_OUTPUT', 0.0006),
        ],
        'gemini' => [
            'input' => (float) env('AI_COST_GEMINI_INPUT', 0.000075),
            'output' => (float) env('AI_COST_GEMINI_OUTPUT', 0.0003),
        ],
        'ollama' => [
            'input' => 0.0,
            'output' => 0.0,
        ],
    ],

    'free_tier' => [
        'daily_request_limit' => (int) env('AI_DAILY_REQUEST_LIMIT', 500),
        'daily_cost_alert_usd' => (float) env('AI_DAILY_COST_ALERT_USD', 1.00),
    ],

    'recommendations' => [
        'cache_ttl' => (int) env('AI_RECOMMENDATIONS_CACHE_TTL', 86400),
        'candidate_limit' => (int) env('AI_RECOMMENDATIONS_CANDIDATE_LIMIT', 30),
        'result_limit' => (int) env('AI_RECOMMENDATIONS_RESULT_LIMIT', 6),
    ],

    'graceful_message' => 'Personalized suggestions are temporarily unavailable. Browse our catalog or check back shortly.',

];
