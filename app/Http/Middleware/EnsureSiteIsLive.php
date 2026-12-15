<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hides a page until the site goes live (config oof.site_live): until then
 * visitors are sent to the holding page on "/".
 */
class EnsureSiteIsLive
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('oof.site_live')) {
            return redirect()->route('home');
        }

        return $next($request);
    }
}
