<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets Cloudflare keep a public catalogue response for a short time, so a
 * flood of identical reads is answered at the edge instead of by this server.
 *
 * Only successful GETs are marked; errors and anything carrying a cookie stay
 * uncacheable. Browsers still revalidate every time (max-age=0), so a change
 * made in the admin or synced from the POS shows within $seconds.
 */
class EdgeCache
{
    public function handle(Request $request, Closure $next, string $seconds = '60'): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET') && $response->getStatusCode() === 200 && ! $response->headers->has('Set-Cookie')) {
            $response->headers->set('Cache-Control', 'public, max-age=0, s-maxage='.(int) $seconds);
        }

        return $response;
    }
}
