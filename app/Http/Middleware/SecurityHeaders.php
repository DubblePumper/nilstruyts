<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $headers->set('X-Frame-Options', 'DENY');
        $dev = app()->isLocal() && Vite::isRunningHot();
        $vite = $dev ? ' http://localhost:5173 http://127.0.0.1:5173 http://[::1]:5173' : '';
        $styles = $dev ? $vite." 'unsafe-inline'" : '';
        $connect = $dev ? $vite.' ws://localhost:5173 ws://127.0.0.1:5173 ws://[::1]:5173' : '';
        $scripts = $vite;
        if ($request->routeIs('home', 'projects.show', 'privacy')) {
            $scripts .= ' https://www.googletagmanager.com';
            $connect .= ' https://www.googletagmanager.com https://www.google-analytics.com https://region1.google-analytics.com https://analytics.google.com https://region1.analytics.google.com';
        }
        $headers->set('Content-Security-Policy', "default-src 'self'; base-uri 'none'; object-src 'none'; frame-ancestors 'none'; form-action 'self'; script-src 'self'{$scripts}; style-src 'self'{$styles}; connect-src 'self'{$connect}; img-src 'self' https:; media-src 'self' https:; frame-src https://www.youtube-nocookie.com https://player.vimeo.com");

        if ($request->is('beheer', 'beheer/*')) {
            $headers->set('X-Robots-Tag', 'noindex, nofollow');
        }
        if ($request->hasSession()) {
            $headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }
}
