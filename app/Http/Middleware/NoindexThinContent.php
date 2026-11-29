<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kept so existing route registrations keep working. Artist and album pages are
 * now always indexable, even before they have songs; only the per-page
 * "noindex" setting can hide them from search engines.
 */
class NoindexThinContent
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }
}
