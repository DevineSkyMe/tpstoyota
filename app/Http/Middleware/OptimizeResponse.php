<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Compresses text/HTML/JSON responses with gzip when supported by the client,
 * dramatically cutting document transfer size even on PHP's built-in server.
 */
class OptimizeResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if (
            app()->runningUnitTests()
            || ! function_exists('gzencode')
            || $response instanceof StreamedResponse
            || $response instanceof BinaryFileResponse
            || $response->headers->has('Content-Encoding')
            || ! str_contains(strtolower((string) $request->header('Accept-Encoding', '')), 'gzip')
        ) {
            return $response;
        }

        $contentType = strtolower((string) $response->headers->get('Content-Type', ''));
        $compressible = str_contains($contentType, 'text/html')
            || str_contains($contentType, 'application/json')
            || str_contains($contentType, 'text/css')
            || str_contains($contentType, 'javascript')
            || str_contains($contentType, 'image/svg+xml');

        if (! $compressible) {
            return $response;
        }

        $content = $response->getContent();
        if (! is_string($content) || strlen($content) < 1024) {
            return $response;
        }

        $compressed = @gzencode($content, 6);
        if ($compressed === false || strlen($compressed) >= strlen($content)) {
            return $response;
        }

        $response->setContent($compressed);
        $response->headers->set('Content-Encoding', 'gzip');
        $response->headers->set('Vary', 'Accept-Encoding', false);
        $response->headers->set('Content-Length', (string) strlen($compressed));

        return $response;
    }
}
