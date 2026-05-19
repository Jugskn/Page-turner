<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiFieldFilterMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->filled('fields') || ! $response instanceof JsonResponse) {
            return $response;
        }

        $fields = array_map('trim', explode(',', $request->string('fields')->toString()));
        $data = $response->getData(true);

        if (! is_array($data)) {
            return $response;
        }

        $response->setData($this->filterData($data, $fields));

        return $response;
    }

    protected function filterData(array $data, array $fields): array
    {
        if (array_is_list($data)) {
            return array_map(fn ($item) => is_array($item) ? $this->filterRow($item, $fields) : $item, $data);
        }

        return $this->filterRow($data, $fields);
    }

    protected function filterRow(array $row, array $fields): array
    {
        $camelFields = array_map(
            fn ($field) => lcfirst(str_replace('_', '', ucwords($field, '_'))),
            $fields
        );

        $filtered = [];

        foreach ($row as $key => $value) {
            if (in_array($key, $fields, true) || in_array($key, $camelFields, true)) {
                $filtered[$key] = is_array($value) ? $this->filterData($value, $fields) : $value;
            }
        }

        return $filtered;
    }
}
