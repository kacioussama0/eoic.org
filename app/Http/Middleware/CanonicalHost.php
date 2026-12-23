<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Send www and plain-http visitors to the one public address, so search engines see a single site. */
class CanonicalHost
{
    public function handle(Request $request, Closure $next)
    {
        $host = parse_url(config('seo.url'), PHP_URL_HOST);
        $isVariant = $request->getHost() === "www.$host" || ($request->getHost() === $host && ! $request->isSecure());

        if ($isVariant && $request->isMethodCacheable()) {
            return redirect()->away(config('seo.url') . $request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
