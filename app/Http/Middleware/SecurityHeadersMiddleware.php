<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * OWASP Top 10 Hardening Middleware (A02, A03, A05):
 * - Enforces strict security headers (CSP, X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, HSTS)
 * - Removes server fingerprinting headers (X-Powered-By)
 * - Prevents caching of sensitive authenticated pages
 */
class SecurityHeadersMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->remove('X-Powered-By');

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        $response->headers->set('X-Content-Type-Options', 'nosniff', false);
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none', false);
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin', false);
        $response->headers->set(
            'Permissions-Policy',
            'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()',
            false,
        );

        if ($request->isSecure()) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains',
                false,
            );
        }

        // Content Security Policy calibrated for Laravel 13 + Livewire 4 + Alpine.js + Chart.js + QRCode canvas
        if (! $response->headers->has('Content-Security-Policy')) {
            $isLocalDev = app()->environment('local');
            $viteOrigins = $isLocalDev ? ' http://127.0.0.1:5173 http://localhost:5173 ws://127.0.0.1:5173 ws://localhost:5173' : '';

            $csp = implode('; ', [
                "default-src 'self'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'self'",
                "object-src 'none'",
                "script-src 'self' 'unsafe-inline' 'unsafe-eval'{$viteOrigins}",
                "style-src 'self' 'unsafe-inline'{$viteOrigins}",
                "img-src 'self' data: blob:{$viteOrigins}",
                "font-src 'self' data:{$viteOrigins}",
                "connect-src 'self'{$viteOrigins}",
            ]);

            $response->headers->set('Content-Security-Policy', $csp);
        }

        // Prevent browser/proxy caching of sensitive authenticated pages (OWASP A02)
        $isFileDownload = $response instanceof StreamedResponse || $response instanceof BinaryFileResponse;
        if ($request->user() !== null && ! $isFileDownload) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }
}
