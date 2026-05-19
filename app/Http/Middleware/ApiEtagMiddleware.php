<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiEtagMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethod('GET') || ! $response instanceof JsonResponse) {
            return $response;
        }

        $etag = '"'.sha1($response->getContent()).'"';

        if ($request->header('If-None-Match') === $etag) {
            return response('', 304)->setEtag(substr($etag, 1, -1));
        }

        $response->setEtag(substr($etag, 1, -1));

        return $response;
    }
}
