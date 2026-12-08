<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Adds basic security headers to every response.
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Prevent browser from guessing file types.
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        // Prevent the site from being embedded in other sites (clickjacking protection).
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        // Control how much referrer info is sent.
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // Disable browser features this app does not need.
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        return $response;
    }
}
