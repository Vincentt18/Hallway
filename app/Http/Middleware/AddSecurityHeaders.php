<?php

namespace App\Http\Middleware;

use App\Support\Media;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class AddSecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // A fresh nonce per request: Vite's script tags and our two inline scripts carry it,
        // so they run while any script injected into a page does not.
        $nonce = Vite::useCspNonce();

        $response = $next($request);
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        if ($this->shouldSendCsp($response)) {
            $response->headers->set('Content-Security-Policy', $this->policy($nonce));
        }

        // Browsers ignore HSTS over plain HTTP, and sending it there would break local development.
        if ($request->secure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }

    private function policy(string $nonce): string
    {
        // Uploads kept in S3-style buckets load from the bucket's own address.
        $images = trim(implode(' ', ["'self' data: blob:", ...Media::imageOrigins()]));

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'",
            "style-src 'self' https://fonts.googleapis.com",
            "font-src 'self' https://fonts.gstatic.com",
            "img-src {$images}",
            "connect-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }

    /**
     * Skipped while the Vite dev server is running (it injects styles and connects to its
     * own port) and on Laravel's debug error page, which relies on inline scripts. Built
     * assets, which production always uses, get the policy.
     */
    private function shouldSendCsp(Response $response): bool
    {
        if (Vite::isRunningHot()) {
            return false;
        }

        return ! (config('app.debug') && property_exists($response, 'exception') && $response->exception);
    }
}
