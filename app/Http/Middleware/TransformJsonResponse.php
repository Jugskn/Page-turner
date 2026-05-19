<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TransformJsonResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $response instanceof JsonResponse) {
            return $response;
        }

        $data = $response->getData(true);

        if (is_array($data)) {
            $response->setData($this->transformKeys($data));
        }

        return $response;
    }

    protected function transformKeys(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            $camelKey = lcfirst(str_replace('_', '', ucwords((string) $key, '_')));

            if (is_array($value)) {
                $result[$camelKey] = $this->transformKeys($value);
            } else {
                $result[$camelKey] = $value;
            }
        }

        return $result;
    }
}
