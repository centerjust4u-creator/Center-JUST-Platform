<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->add([
            'X-Content-Type-Options' => 'nosniff',
            // Only a game may be framed, and only by our own page.
            'X-Frame-Options' => $response->headers->get('X-Frame-Options', 'DENY'),
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
            'Referrer-Policy' => $response->headers->get('Referrer-Policy', 'strict-origin-when-cross-origin'),
        ]);
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }
        // Laravel's own error page for developers needs inline scripts, so it is exempt.
        if (! config('app.debug') && ! $response->headers->has('Content-Security-Policy')) {
            // The administration and instructor pages are built with Filament, which writes scripts and styles inside the page.
            $panel = $request->is('admin', 'admin/*', 'teach', 'teach/*');
            $inline = $panel ? " script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline';" : '';
            // A chosen file is previewed, measured and resized inside the browser before it is sent.
            $files = $panel ? " img-src 'self' data: blob:; media-src 'self' blob:; worker-src 'self' blob:;" : " img-src 'self' data:;";
            $response->headers->set('Content-Security-Policy',
                "default-src 'self';{$inline}{$files} object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
        }

        return $response;
    }
}
