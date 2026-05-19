<?php

namespace App\Http\Middleware;

use App\Models\ApiRateLimitViolation;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ApiRateLimitByRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $limiter = $this->resolveLimiter($request);
        $key = $this->resolveKey($request, $limiter);

        if (RateLimiter::tooManyAttempts($key, $this->maxAttempts($limiter))) {
            $this->logViolation($request, $limiter);

            return $this->buildTooManyRequestsResponse($key, $limiter);
        }

        RateLimiter::hit($key, 60);

        $response = $next($request);

        return $this->attachRateLimitHeaders($response, $key, $limiter);
    }

    protected function resolveLimiter(Request $request): string
    {
        $user = $request->user();

        if ($user?->isAdmin()) {
            return 'api-admin';
        }

        if ($user && ($user->role ?? null) === 'premium') {
            return 'api-premium';
        }

        if ($user) {
            return 'api-standard';
        }

        return 'api-public';
    }

    protected function resolveKey(Request $request, string $limiter): string
    {
        $user = $request->user();

        return $limiter.':'.($user?->id ?: $request->ip());
    }

    protected function maxAttempts(string $limiter): int
    {
        return match ($limiter) {
            'api-admin' => 1000,
            'api-premium' => 300,
            'api-standard' => 60,
            default => 30,
        };
    }

    protected function buildTooManyRequestsResponse(string $key, string $limiter): Response
    {
        $retryAfter = RateLimiter::availableIn($key);

        return response()->json([
            'message' => 'Too many requests. Please slow down.',
            'retryAfter' => $retryAfter,
        ], 429, [
            'Retry-After' => $retryAfter,
            'X-RateLimit-Limit' => $this->maxAttempts($limiter),
            'X-RateLimit-Remaining' => 0,
        ]);
    }

    protected function attachRateLimitHeaders(Response $response, string $key, string $limiter): Response
    {
        $max = $this->maxAttempts($limiter);
        $remaining = max(0, $max - RateLimiter::attempts($key));

        $response->headers->set('X-RateLimit-Limit', (string) $max);
        $response->headers->set('X-RateLimit-Remaining', (string) $remaining);

        return $response;
    }

    protected function logViolation(Request $request, string $limiter): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('api_rate_limit_violations')) {
            return;
        }

        ApiRateLimitViolation::query()->create([
            'limiter' => $limiter,
            'route' => $request->path(),
            'ip_address' => $request->ip(),
            'user_id' => $request->user()?->id,
        ]);
    }
}
