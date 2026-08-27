<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browser security headers for the BFF. Nginx edge also sets these;
 * this covers responses that bypass or sit behind a misconfigured proxy.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        // Exam / LiveKit need camera, mic, and screen capture on this origin.
        $csp = implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
            "object-src 'none'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://cdn.tailwindcss.com",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net https://cdn.tailwindcss.com",
            "font-src 'self' data: https://fonts.gstatic.com https://cdn.jsdelivr.net",
            "img-src 'self' data: blob: https:",
            "media-src 'self' blob: mediastream:",
            "worker-src 'self' blob:",
            "connect-src 'self' https: wss: ws: blob:",
            "frame-src 'self' blob:",
        ]);

        $setIfMissing = function (string $name, string $value) use ($response): void {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        };

        $setIfMissing('X-Frame-Options', 'SAMEORIGIN');
        $setIfMissing('X-Content-Type-Options', 'nosniff');
        $setIfMissing('Referrer-Policy', 'strict-origin-when-cross-origin');
        $setIfMissing(
            'Permissions-Policy',
            'accelerometer=(), camera=(self), display-capture=(self), geolocation=(), gyroscope=(), microphone=(self), payment=(), usb=()'
        );
        $setIfMissing('Content-Security-Policy', $csp);
        $setIfMissing('X-XSS-Protection', '0');

        if ($request->isSecure() || strtolower((string) $request->header('X-Forwarded-Proto')) === 'https') {
            $setIfMissing('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Do not advertise framework stack.
        $response->headers->remove('X-Powered-By');

        return $response;
    }
}
